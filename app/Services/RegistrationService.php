<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Exceptions\RegistrationException;
use App\Models\CulturalEvent;
use App\Models\Registration;
use App\Models\User;
use App\Notifications\WaitlistPromoted;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * All seat, waitlist and attendance rules live here so controllers stay thin and every
 * entry point (student, organizer, admin, capacity change) behaves identically.
 *
 * Overbooking protection: every seat-changing operation runs in a transaction that first
 * takes a row lock (SELECT ... FOR UPDATE) on the event. Concurrent requests for the same
 * event therefore queue up and each one sees the up-to-date seat count.
 */
class RegistrationService
{
    /** Register a student, or put them on the waitlist when the event is full. */
    public function register(User $user, CulturalEvent $event): Registration
    {
        return DB::transaction(function () use ($user, $event) {
            $locked = $this->lockEvent($event);

            if ($reason = $locked->registrationClosedReason()) {
                throw new RegistrationException($reason, 422, 'closed');
            }

            $registration = Registration::where('cultural_event_id', $locked->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($registration && ! $registration->isCancelled()) {
                throw new RegistrationException(
                    $registration->isWaitlisted()
                        ? 'You are already on the waitlist for this event.'
                        : 'You are already registered for this event.',
                    409,
                    'duplicate'
                );
            }

            $hasSeat = $this->seatsTaken($locked) < $locked->capacity;

            // Re-registering after a cancellation re-uses the same row (unique user+event key).
            $registration ??= (new Registration)->forceFill([
                'cultural_event_id' => $locked->id,
                'user_id' => $user->id,
            ]);

            $registration->forceFill([
                'status' => $hasSeat ? RegistrationStatus::Confirmed : RegistrationStatus::Waitlisted,
                'qr_token' => $hasSeat ? Registration::newToken() : null,
                'waitlisted_at' => $hasSeat ? null : now(),
                'promoted_at' => null,
                'cancelled_at' => null,
                'attended_at' => null,
                'checked_in_by' => null,
            ]);

            try {
                $registration->save();
            } catch (UniqueConstraintViolationException) {
                // Two simultaneous first-time submits by the same student: the DB unique key wins.
                throw new RegistrationException('You are already registered for this event.', 409, 'duplicate');
            }

            return $registration->setRelation('event', $locked);
        });
    }

    /**
     * Cancel a registration (or leave the waitlist) and hand a freed seat to the next person.
     *
     * @param  bool  $byStaff  Organizer/admin removals may happen after the event has started.
     */
    public function cancel(Registration $registration, bool $byStaff = false): Collection
    {
        $promoted = DB::transaction(function () use ($registration, $byStaff) {
            $event = $this->lockEvent($registration->event()->firstOrFail());
            $registration = Registration::whereKey($registration->id)->lockForUpdate()->firstOrFail();

            if ($registration->isCancelled()) {
                throw new RegistrationException('This registration is already cancelled.', 409, 'cancelled');
            }
            if ($registration->hasAttended()) {
                throw new RegistrationException('Attendance was already recorded, so this registration can no longer be cancelled.', 422, 'attended');
            }
            if (! $byStaff && ! $event->starts_at->isFuture()) {
                throw new RegistrationException('The event has already started, so the registration can no longer be cancelled.', 422, 'closed');
            }

            $heldSeat = $registration->isConfirmed();

            $registration->forceFill([
                'status' => RegistrationStatus::Cancelled,
                // qr_token is kept so a scan can report "cancelled"; only confirmed rows can check in,
                // and registering again issues a new token.
                'waitlisted_at' => null,
                'cancelled_at' => now(),
            ])->save();

            return $heldSeat ? $this->promoteFromWaitlist($event) : collect();
        });

        $this->notifyPromoted($promoted);

        return $promoted;
    }

    /** Give freed seats (cancellation or higher capacity) to the waitlist, oldest first. */
    public function syncWaitlist(CulturalEvent $event): Collection
    {
        $promoted = DB::transaction(fn () => $this->promoteFromWaitlist($this->lockEvent($event)));

        $this->notifyPromoted($promoted);

        return $promoted;
    }

    /**
     * Must run inside a transaction that already holds the event lock.
     *
     * @return Collection<int, Registration>
     */
    protected function promoteFromWaitlist(CulturalEvent $event): Collection
    {
        if ($event->status !== 'Upcoming' || ! $event->isApproved()) {
            return collect();
        }

        $free = $event->capacity - $this->seatsTaken($event);
        if ($free <= 0) {
            return collect();
        }

        $next = Registration::where('cultural_event_id', $event->id)
            ->where('status', RegistrationStatus::Waitlisted->value)
            ->orderBy('waitlisted_at')->orderBy('id')
            ->limit($free)
            ->lockForUpdate()
            ->get();

        foreach ($next as $registration) {
            $registration->forceFill([
                'status' => RegistrationStatus::Confirmed,
                'qr_token' => Registration::newToken(),
                'waitlisted_at' => null,
                'promoted_at' => now(),
            ])->save();
            $registration->setRelation('event', $event);
            $registration->loadMissing('user');
            ActivityLogger::log(
                'registration.promoted',
                'registrations',
                "Auto-promoted {$registration->user->name} from waitlist for \"{$event->event_name}\".",
                $registration,
                $registration->user
            );
        }

        return $next;
    }

    /* ------------------------------------------------------------------ attendance */

    /**
     * Mark attendance from a scanned QR payload.
     *
     * @param  int|null  $expectedEventId  When the scanner screen is locked to one event.
     */
    public function checkInByToken(string $scanned, User $scanner, ?int $expectedEventId = null): Registration
    {
        $token = Registration::normalizeToken($scanned);

        $registration = $token === '' ? null : Registration::with(['event', 'user'])->where('qr_token', $token)->first();

        if (! $registration) {
            throw new RegistrationException('This QR code does not match any ticket.', 404, 'invalid');
        }

        $event = $registration->event;

        if (! $scanner->can('manageAttendance', $event)) {
            throw new RegistrationException('You are not allowed to check people in for this event.', 403, 'forbidden');
        }
        if ($expectedEventId !== null && $expectedEventId !== $event->id) {
            throw new RegistrationException("This ticket is for a different event: \"{$event->event_name}\".", 422, 'wrong_event');
        }

        if ($registration->isCancelled()) {
            throw new RegistrationException("{$registration->user->name}'s registration was cancelled.", 422, 'cancelled');
        }

        return $this->markAttended($registration, $scanner, enforceWindow: true);
    }

    /** Core check-in used by both QR scans and the organizer's manual button. */
    public function markAttended(Registration $registration, User $by, bool $enforceWindow = false): Registration
    {
        $event = $registration->event;

        if (! $registration->isConfirmed()) {
            throw new RegistrationException('Only confirmed registrations can be checked in.', 422, 'not_confirmed');
        }
        if ($enforceWindow && ! $event->isCheckInOpen()) {
            throw new RegistrationException('Check-in is not open for this event right now.', 422, 'window_closed');
        }

        // Atomic: only the first of two simultaneous scans changes a row.
        $updated = Registration::whereKey($registration->id)
            ->where('status', RegistrationStatus::Confirmed->value)
            ->whereNull('attended_at')
            ->update(['attended_at' => now(), 'checked_in_by' => $by->id, 'updated_at' => now()]);

        $registration->refresh();

        if ($updated === 0) {
            $at = $registration->attended_at?->format('h:i A');
            throw new RegistrationException(
                "{$registration->user->name} was already checked in" . ($at ? " at {$at}." : '.'),
                409,
                'duplicate'
            );
        }

        return $registration;
    }

    public function undoAttendance(Registration $registration): Registration
    {
        $registration->forceFill(['attended_at' => null, 'checked_in_by' => null])->save();

        return $registration;
    }

    /* ------------------------------------------------------------------ helpers */

    protected function lockEvent(CulturalEvent $event): CulturalEvent
    {
        return CulturalEvent::whereKey($event->id)->lockForUpdate()->firstOrFail();
    }

    protected function seatsTaken(CulturalEvent $event): int
    {
        return Registration::where('cultural_event_id', $event->id)
            ->where('status', RegistrationStatus::Confirmed->value)
            ->count();
    }

    protected function notifyPromoted(Collection $promoted): void
    {
        foreach ($promoted as $registration) {
            try {
                $registration->loadMissing('user', 'event');
                $registration->user->notify(new WaitlistPromoted($registration));
            } catch (\Throwable $e) {
                // A mail outage must never undo a seat that was already granted.
                report($e);
            }
        }
    }
}
