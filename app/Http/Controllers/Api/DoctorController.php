<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class DoctorController extends Controller
{
    public function index(Request $request)
    {
        $doctors = Doctor::with(['user:id,name', 'specialties:id,name'])
            ->where('is_active', true)
            ->when($request->filled('specialty_id'), fn ($query) =>
                $query->whereHas('specialties', fn ($specialtyQuery) =>
                    $specialtyQuery->whereKey($request->integer('specialty_id'))
                )
            )->paginate(15);

        return ApiResponse::success('Doctors loaded.', $doctors);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id', 'unique:doctors,user_id'],
            'consultation_minutes' => ['required', 'integer', 'min:10', 'max:180'],
            'bio' => ['nullable', 'string'],
            'specialty_ids' => ['required', 'array', 'min:1'],
            'specialty_ids.*' => ['integer', 'exists:specialties,id'],
        ]);

        $doctorUser = \App\Models\User::findOrFail($data['user_id']);
        $doctorUser->assignRole('doctor');

        $doctor = Doctor::create(collect($data)->except('specialty_ids')->all());
        $doctor->specialties()->sync($data['specialty_ids']);

        return ApiResponse::success('Doctor profile created.', $doctor->load(['user', 'specialties']), 201);
    }

    public function update(Request $request, Doctor $doctor)
    {
        $data = $request->validate([
            'consultation_minutes' => ['sometimes', 'integer', 'min:10', 'max:180'],
            'bio' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
            'specialty_ids' => ['sometimes', 'array', 'min:1'],
            'specialty_ids.*' => ['integer', 'exists:specialties,id'],
        ]);

        $doctor->update(collect($data)->except('specialty_ids')->all());
        if (array_key_exists('specialty_ids', $data)) {
            $doctor->specialties()->sync($data['specialty_ids']);
        }

        return ApiResponse::success('Doctor profile updated.', $doctor->load(['user', 'specialties']));
    }

    public function destroy(Doctor $doctor)
    {
        if ($doctor->appointments()->exists()) {
            return ApiResponse::error('A doctor with appointment history cannot be deleted.', 409);
        }

        $doctor->user->removeRole('doctor');
        $doctor->delete();

        return ApiResponse::success('Doctor profile deleted.');
    }

    public function setSchedule(Request $request, Doctor $doctor)
    {
        $data = $request->validate([
            'schedules' => ['required', 'array', 'min:1'],
            'schedules.*.day_of_week' => ['required', 'integer', 'between:0,6'],
            'schedules.*.start_time' => ['required', 'date_format:H:i'],
            'schedules.*.end_time' => ['required', 'date_format:H:i', 'after:schedules.*.start_time'],
        ]);

        if ($doctor->appointments()
            ->where('starts_at', '>', now())
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->exists()) {
            return ApiResponse::error(
                'The doctor has future appointments. Reschedule them before changing the weekly schedule.',
                409
            );
        }

        $days = collect($data['schedules'])->pluck('day_of_week')->unique();

        foreach ($days as $day) {
            $doctor->schedules()->where('day_of_week', $day)->delete();
        }

        foreach ($data['schedules'] as $schedule) {
            $doctor->schedules()->create([
                'day_of_week' => $schedule['day_of_week'],
                'start_time' => $schedule['start_time'],
                'end_time' => $schedule['end_time'],
                'is_active' => true,
            ]);
        }

        return ApiResponse::success('Doctor schedule saved.', $doctor->schedules()->get());
    }
}
