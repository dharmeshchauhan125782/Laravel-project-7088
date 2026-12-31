<?php

namespace App\Policies;

use App\Models\Certificate;
use App\Models\CulturalEvent;
use App\Models\User;

class CertificatePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Certificate $certificate): bool
    {
        return $user->isAdmin()
            || $certificate->user_id === $user->id
            || ($user->isOrganizer() && $certificate->event && $certificate->event->organizer_id === $user->id);
    }

    public function download(User $user, Certificate $certificate): bool
    {
        return $this->view($user, $certificate);
    }

    /** Only the organizer who owns the event may issue or preview certificates for it. */
    public function issueForEvent(User $user, CulturalEvent $event): bool
    {
        return $user->isOrganizer() && $event->organizer_id === $user->id;
    }

    public function reissue(User $user, Certificate $certificate): bool
    {
        return $user->isOrganizer()
            && $certificate->event
            && $certificate->event->organizer_id === $user->id
            && ! $certificate->isRevoked();
    }

    /** Only admins may revoke issued certificates. */
    public function revoke(User $user, Certificate $certificate): bool
    {
        return $user->isAdmin();
    }
}
