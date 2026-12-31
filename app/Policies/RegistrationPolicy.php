<?php

namespace App\Policies;

use App\Models\Registration;
use App\Models\User;

class RegistrationPolicy
{
    /** Owner, the event's organizer, or an admin may see a ticket / QR code. */
    public function view(User $user, Registration $registration): bool
    {
        return $registration->user_id === $user->id || $this->staffOf($user, $registration);
    }

    public function cancel(User $user, Registration $registration): bool
    {
        return $registration->user_id === $user->id || $this->staffOf($user, $registration);
    }

    private function staffOf(User $user, Registration $registration): bool
    {
        return $user->can('manageAttendance', $registration->event);
    }
}
