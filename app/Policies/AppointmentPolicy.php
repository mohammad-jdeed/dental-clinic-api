<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function view(User $user, Appointment $appointment): bool
    {
        if ($user->hasRole('general_manager')) {
            return true;
        }

        if ($user->hasRole('patient')) {
            return $appointment->patient_id === $user->id;
        }

        if ($user->hasRole('doctor')) {
            return $appointment->doctor?->user_id === $user->id;
        }

        return $user->hasRole('receptionist');
    }

    public function updateMedicalRecord(User $user, Appointment $appointment): bool
    {
        return $user->hasRole('doctor')
            && $appointment->doctor?->user_id === $user->id;
    }
}
