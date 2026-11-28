<?php

namespace App\Policies;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function view(User $user, Appointment $appointment): bool
    {
        return $user->isAdmin()
            || $user->id === $appointment->client_id
            || $user->id === $appointment->staff_id;
    }

    public function cancel(User $user, Appointment $appointment): bool
    {
        return $user->isAdmin()
            || $user->id === $appointment->client_id
            || $user->id === $appointment->staff_id;
    }

    public function complete(User $user, Appointment $appointment): bool
    {
        return ($user->isAdmin() || $user->id === $appointment->staff_id)
            && $appointment->status === AppointmentStatus::Confirmed;
    }

    public function review(User $user, Appointment $appointment): bool
    {
        return $user->id === $appointment->client_id
            && $appointment->status === AppointmentStatus::Completed
            && $appointment->review()->doesntExist();
    }
}
