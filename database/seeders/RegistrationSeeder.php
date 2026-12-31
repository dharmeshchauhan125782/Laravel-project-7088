<?php

namespace Database\Seeders;

use App\Enums\RegistrationStatus;
use App\Models\CulturalEvent;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Demo registrations so the analytics charts, waitlist and QR screens have data. */
class RegistrationSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026); // deterministic demo data
        $students = User::where('role', 'student')->orderBy('id')->get();
        $admin = User::where('email', 'admin@example.com')->first();

        foreach (CulturalEvent::approved()->orderBy('event_date')->get() as $event) {
            $past = $event->event_date->isPast() && ! $event->event_date->isToday();
            if ($event->status === 'Cancelled') {
                continue;
            }

            $target = match (true) {
                $event->capacity <= 5 => 8,                          // overfull -> 3 on the waitlist
                $event->event_date->isToday() => 6,
                $past => random_int(7, min(14, $students->count())),
                default => random_int(3, 9),
            };

            $people = $students->shuffle()->take(min($target, $students->count()))->values();
            $seats = 0;

            foreach ($people as $i => $student) {
                $registeredAt = $past
                    ? $event->event_date->copy()->subDays(random_int(2, 25))->setTime(random_int(8, 21), random_int(0, 59))
                    : now()->subDays(random_int(0, 28))->setTime(random_int(8, 21), random_int(0, 59));
                if ($registeredAt->isFuture()) {
                    $registeredAt = now()->subHours(random_int(1, 20));
                }

                $hasSeat = $seats < $event->capacity;
                $seats += $hasSeat ? 1 : 0;

                $reg = (new Registration)->forceFill([
                    'cultural_event_id' => $event->id,
                    'user_id' => $student->id,
                    'status' => $hasSeat ? RegistrationStatus::Confirmed : RegistrationStatus::Waitlisted,
                    'qr_token' => $hasSeat ? Registration::newToken() : null,
                    'waitlisted_at' => $hasSeat ? null : $registeredAt,
                ]);
                $reg->created_at = $registeredAt;
                $reg->updated_at = $registeredAt;

                // ~80% of confirmed students at completed events actually showed up.
                if ($hasSeat && $past && random_int(1, 100) <= 80) {
                    $reg->attended_at = $event->starts_at->copy()->addMinutes(random_int(-20, 40));
                    $reg->checked_in_by = $admin?->id;
                }
                $reg->save();
            }

            // A couple of cancellations for realistic analytics.
            if (! $past && $people->count() > 5) {
                Registration::where('cultural_event_id', $event->id)->where('status', 'confirmed')
                    ->orderByDesc('id')->limit(1)->get()->each(fn ($r) => $r->forceFill([
                        'status' => RegistrationStatus::Cancelled, 'qr_token' => null, 'cancelled_at' => now(),
                    ])->save());
            }
        }
    }
}
