<?php

namespace App\Policies;

use App\Enums\ApprovalStatus;
use App\Enums\RegistrationStatus;
use App\Models\CulturalEvent;
use App\Models\User;

class CulturalEventPolicy
{
    /** Anyone (even guests) may browse the published catalogue. */
    public function viewAny(?User $user): bool
    {
        return true;
    }

    /** Published events are public; unpublished ones only to admins and their own organizer. */
    public function view(?User $user, CulturalEvent $event): bool
    {
        return $event->approval_status === ApprovalStatus::Approved
            || ($user && ($user->isAdmin() || $this->owns($user, $event)));
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, CulturalEvent $event): bool
    {
        return $user->isAdmin() || $this->owns($user, $event);
    }

    /** Organizers may only delete their own events while nobody holds a seat or waitlist spot. */
    public function delete(User $user, CulturalEvent $event): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $this->owns($user, $event)
            && ! $event->registrations()
                ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlisted->value])
                ->exists();
    }

    /** Approve / reject. Admins may review any event; organizers may review their own events. */
    public function review(User $user, CulturalEvent $event): bool
    {
        return $user->isAdmin() || $this->owns($user, $event);
    }

    public function register(User $user, CulturalEvent $event): bool
    {
        return $user->isStudent();
    }

    /** View roster, scan QR codes, mark attendance. */
    public function manageAttendance(User $user, CulturalEvent $event): bool
    {
        return $user->isAdmin() || $this->owns($user, $event);
    }

    /** Only the organizer who owns the event may issue or preview certificates for it. */
    public function issueForEvent(User $user, CulturalEvent $event): bool
    {
        return $this->owns($user, $event);
    }

    public function viewAnalytics(User $user): bool
    {
        return $user->isStaff();
    }

    private function owns(User $user, CulturalEvent $event): bool
    {
        return $user->isOrganizer() && $event->organizer_id === $user->id;
    }
}
