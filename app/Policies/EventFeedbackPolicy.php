<?php

namespace App\Policies;

use App\Enums\RegistrationStatus;
use App\Models\CulturalEvent;
use App\Models\EventFeedback;
use App\Models\User;

class EventFeedbackPolicy
{
    public function create(User $user, CulturalEvent $event): bool
    {
        if (! $user->isStudent() || ! $event->isApproved() || ! $event->isCompleted()) {
            return false;
        }

        $attended = $event->registrations()
            ->where('user_id', $user->id)
            ->where('status', RegistrationStatus::Confirmed->value)
            ->whereNotNull('attended_at')
            ->exists();

        if (! $attended) {
            return false;
        }

        return ! EventFeedback::where('cultural_event_id', $event->id)
            ->where('user_id', $user->id)
            ->exists();
    }

    public function update(User $user, EventFeedback $feedback): bool
    {
        return $user->isStudent()
            && $feedback->user_id === $user->id
            && ! $feedback->is_hidden
            && $feedback->isWithinEditWindow();
    }

    public function moderate(User $user, EventFeedback $feedback): bool
    {
        return $user->isAdmin();
    }
}
