<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MedicalRecordService
{
    public function save(Appointment $appointment, User $doctorUser, array $data): MedicalRecord
    {
        if ($appointment->doctor?->user_id !== $doctorUser->id) {
            abort(403, 'Only the doctor assigned to this appointment can manage its medical record.');
        }

        if (!$appointment->ends_at->isPast()
            || !in_array($appointment->status, [
                \App\Enums\AppointmentStatus::CheckedIn,
                \App\Enums\AppointmentStatus::Completed,
            ], true)) {
            throw ValidationException::withMessages([
                'appointment' => ['The patient must be checked in and the appointment time must have ended.'],
            ]);
        }

        return DB::transaction(function () use ($appointment, $doctorUser, $data) {
            $doctor = $doctorUser->doctorProfile;

            $record = MedicalRecord::updateOrCreate(
                ['appointment_id' => $appointment->id],
                [...$data, 'created_by_doctor_id' => $doctor->id]
            );

            $appointment->update(['status' => \App\Enums\AppointmentStatus::Completed]);

            return $record;
        });
    }
}
