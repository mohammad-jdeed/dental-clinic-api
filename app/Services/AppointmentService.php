<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentService
{
    public function availableTimes(Doctor $doctor, string $date): array
    {
        $day = Carbon::parse($date)->dayOfWeek;
        $schedules = $doctor->schedules()
            ->where('day_of_week', $day)
            ->where('is_active', true)
            ->orderBy('start_time')
            ->get();

        if ($schedules->isEmpty()) {
            return [];
        }

        $duration = $doctor->consultation_minutes;

        $bookedAppointments = $doctor->appointments()
            ->whereDate('starts_at', $date)
            ->whereNotIn('status', [
                AppointmentStatus::Cancelled->value,
                AppointmentStatus::NoShow->value,
            ])
            ->get(['starts_at', 'ends_at']);

        $availableTimes = [];
        foreach ($schedules as $schedule) {
            $start = Carbon::parse($date.' '.$schedule->start_time);
            $end = Carbon::parse($date.' '.$schedule->end_time);

            while ($start->copy()->addMinutes($duration)->lte($end)) {
                $slotStart = $start->copy();
                $slotEnd = $start->copy()->addMinutes($duration);

                $isBooked = $bookedAppointments->contains(function ($appointment) use ($slotStart, $slotEnd) {
                    return $slotStart->lt($appointment->ends_at)
                        && $slotEnd->gt($appointment->starts_at);
                });

                if (!$isBooked && $slotStart->isFuture()) {
                    $availableTimes[] = [
                        'starts_at' => $slotStart->toDateTimeString(),
                        'ends_at' => $slotEnd->toDateTimeString(),
                    ];
                }

                $start->addMinutes($duration);
            }
        }

        return $availableTimes;
    }

    public function book(User $actor, array $data): Appointment
    {
        $patientId = $actor->hasAnyRole(['general_manager', 'receptionist'])
            ? ($data['patient_id'] ?? null)
            : $actor->id;

        if (!$patientId) {
            throw ValidationException::withMessages([
                'patient_id' => ['A patient must be selected for reception bookings.'],
            ]);
        }

        $startsAt = Carbon::parse($data['starts_at']);
        return DB::transaction(function () use ($actor, $data, $patientId, $startsAt) {
            $doctor = Doctor::query()->lockForUpdate()->findOrFail($data['doctor_id']);

            if (!$doctor->is_active) {
                throw ValidationException::withMessages(['doctor_id' => ['This doctor is not available.']]);
            }

            if (!$doctor->specialties()->whereKey($data['specialty_id'])->exists()) {
                throw ValidationException::withMessages(['specialty_id' => ['This doctor does not have this specialty.']]);
            }

            $patient = User::query()->lockForUpdate()->findOrFail($patientId);
            if (!$patient->hasRole('patient') || !$patient->is_active) {
                throw ValidationException::withMessages(['patient_id' => ['The selected patient cannot book appointments.']]);
            }

            if ($patient->is_restricted && $patient->restricted_until?->isFuture()
                && !$actor->hasAnyRole(['general_manager', 'receptionist'])) {
                throw ValidationException::withMessages(['patient_id' => ['Your account is temporarily restricted from self-booking.']]);
            }

            if ($startsAt->lte(now())) {
                throw ValidationException::withMessages(['starts_at' => ['Appointments must be in the future.']]);
            }

            $duration = $doctor->consultation_minutes;
            $endsAt = $startsAt->copy()->addMinutes($duration);
            $day = $startsAt->dayOfWeek;
            $time = $startsAt->format('H:i:s');

            $schedule = $doctor->schedules()
                ->where('day_of_week', $day)
                ->where('is_active', true)
                ->where('start_time', '<=', $time)
                ->where('end_time', '>=', $endsAt->format('H:i:s'))
                ->first();

            if (!$schedule) {
                throw ValidationException::withMessages(['starts_at' => ['The selected time is outside the doctor schedule.']]);
            }

            $scheduleStart = Carbon::parse($startsAt->toDateString().' '.$schedule->start_time);
            if ($scheduleStart->diffInMinutes($startsAt) % $duration !== 0) {
                throw ValidationException::withMessages(['starts_at' => ['The selected time does not match the doctor appointment intervals.']]);
            }

            $doctorConflict = Appointment::query()
                ->where('doctor_id', $doctor->id)
                ->whereNotIn('status', [AppointmentStatus::Cancelled->value, AppointmentStatus::NoShow->value])
                ->where('starts_at', '<', $endsAt)
                ->where('ends_at', '>', $startsAt)
                ->exists();

            if ($doctorConflict) {
                throw ValidationException::withMessages(['starts_at' => ['This appointment time has already been booked.']]);
            }

            $patientConflict = Appointment::query()
                ->where('patient_id', $patient->id)
                ->whereNotIn('status', [AppointmentStatus::Cancelled->value, AppointmentStatus::NoShow->value])
                ->where('starts_at', '<', $endsAt)
                ->where('ends_at', '>', $startsAt)
                ->exists();

            if ($patientConflict) {
                throw ValidationException::withMessages(['starts_at' => ['The patient already has an appointment at this time.']]);
            }

            return Appointment::create([
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'specialty_id' => $data['specialty_id'],
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => AppointmentStatus::Confirmed,
                'created_by' => $actor->id,
                'notes' => $data['notes'] ?? null,
            ]);
        }, 3);
    }

    public function cancel(Appointment $appointment): Appointment
    {
        if (in_array($appointment->status, [AppointmentStatus::Cancelled, AppointmentStatus::Completed, AppointmentStatus::NoShow], true)) {
            throw ValidationException::withMessages(['appointment' => ['This appointment cannot be cancelled.']]);
        }

        $appointment->update([
            'status' => AppointmentStatus::Cancelled,
            'cancelled_at' => now(),
        ]);

        return $appointment->refresh();
    }

    public function markNoShow(Appointment $appointment): void
    {
        DB::transaction(function () use ($appointment) {
            $appointment = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);
            if ($appointment->status !== AppointmentStatus::Confirmed || $appointment->starts_at->isFuture()) {
                throw ValidationException::withMessages(['status' => ['Only started, confirmed appointments can be marked as no-show.']]);
            }

            $appointment->update(['status' => AppointmentStatus::NoShow]);

            $recentNoShows = Appointment::query()
                ->where('patient_id', $appointment->patient_id)
                ->where('status', AppointmentStatus::NoShow)
                ->where('starts_at', '>=', now()->subDays(60))
                ->count();

            if ($recentNoShows >= 2) {
                User::whereKey($appointment->patient_id)->update([
                    'is_restricted' => true,
                    'restricted_until' => now()->addDays(14),
                ]);
            }
        });
    }
}
