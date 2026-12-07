<?php

namespace App\Http\Controllers\Api;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Services\AppointmentService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function __construct(private AppointmentService $appointmentService)
    {
    }

    public function index(Request $request)
    {
        abort_unless($request->user()->hasAnyRole(['general_manager', 'receptionist']), 403);

        $appointments = Appointment::with(['patient:id,name,phone', 'doctor.user:id,name', 'specialty:id,name'])
            ->when($request->filled('date'), fn ($query) => $query->whereDate('starts_at', $request->input('date')))
            ->when($request->filled('doctor_id'), fn ($query) => $query->where('doctor_id', $request->integer('doctor_id')))
            ->when($request->filled('patient_id'), fn ($query) => $query->where('patient_id', $request->integer('patient_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->orderBy('starts_at')
            ->paginate(20);

        return ApiResponse::success('Clinic appointments loaded.', AppointmentResource::collection($appointments));
    }

    public function show(Appointment $appointment)
    {
        $this->authorize('view', $appointment);
        $appointment->load(['patient:id,name,phone', 'doctor.user:id,name', 'specialty:id,name']);

        $user = auth()->user();
        if (!$user->hasRole('receptionist') && ($appointment->status === AppointmentStatus::Completed || $user->hasRole('general_manager') || $user->hasRole('doctor'))) {
            $appointment->load('medicalRecord');
        }

        return ApiResponse::success('Appointment loaded.', new AppointmentResource($appointment));
    }

    public function available(Request $request, Doctor $doctor)
    {
        $data = $request->validate(['date' => ['required', 'date', 'after_or_equal:today']]);
        return ApiResponse::success(
            'Available appointment times loaded.',
            $this->appointmentService->availableTimes($doctor, $data['date'])
        );
    }

    public function store(StoreAppointmentRequest $request)
    {
        $appointment = $this->appointmentService->book($request->user(), $request->validated());
        return ApiResponse::success(
            'Appointment booked successfully.',
            new AppointmentResource($appointment->load(['doctor.user', 'specialty', 'patient'])),
            201
        );
    }

    public function myAppointments(Request $request)
    {
        $appointments = Appointment::with(['doctor.user', 'specialty', 'medicalRecord'])
            ->where('patient_id', $request->user()->id)
            ->when($request->filled('status'), fn ($query) =>
                $query->where('status', $request->string('status')->toString())
            )
            ->when($request->input('period') === 'upcoming', fn ($query) => $query->where('starts_at', '>=', now()))
            ->when($request->input('period') === 'past', fn ($query) => $query->where('starts_at', '<', now()))
            ->orderBy('starts_at')
            ->paginate(15);

        return ApiResponse::success('Your appointments loaded.', AppointmentResource::collection($appointments));
    }

    public function cancel(Appointment $appointment, Request $request)
    {
        $this->authorize('view', $appointment);

        if ($request->user()->hasRole('patient')
            && $appointment->starts_at->diffInHours(now(), false) > -6) {
            return ApiResponse::error('Patients can cancel at least 6 hours before the appointment. Please contact reception.', 422);
        }

        if (!$request->user()->hasAnyRole(['patient', 'receptionist', 'general_manager'])) {
            abort(403);
        }

        $appointment = $this->appointmentService->cancel($appointment);
        return ApiResponse::success('Appointment cancelled.', new AppointmentResource($appointment));
    }

    public function doctorSchedule(Request $request)
    {
        $doctor = $request->user()->doctorProfile;
        abort_unless($doctor, 403);

        $appointments = Appointment::with(['patient:id,name,phone', 'specialty:id,name'])
            ->where('doctor_id', $doctor->id)
            ->whereDate('starts_at', $request->input('date', today()))
            ->orderBy('starts_at')
            ->get();

        return ApiResponse::success('Doctor schedule loaded.', AppointmentResource::collection($appointments));
    }

    public function checkIn(Appointment $appointment)
    {
        $this->authorize('view', $appointment);
        abort_unless(auth()->user()->hasAnyRole(['receptionist', 'general_manager']), 403);

        if ($appointment->status !== AppointmentStatus::Confirmed) {
            return ApiResponse::error('Only confirmed appointments can be checked in.', 422);
        }

        $appointment->update([
            'status' => AppointmentStatus::CheckedIn,
            'checked_in_at' => now(),
        ]);

        return ApiResponse::success('Patient checked in.', new AppointmentResource($appointment->refresh()));
    }

    public function noShow(Appointment $appointment, Request $request)
    {
        abort_unless($request->user()->hasAnyRole(['receptionist', 'general_manager']), 403);
        $this->appointmentService->markNoShow($appointment);
        return ApiResponse::success('Appointment marked as no-show.', new AppointmentResource($appointment->refresh()));
    }
}
