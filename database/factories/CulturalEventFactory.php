<?php

namespace Database\Factories;

use App\Enums\ApprovalStatus;
use App\Models\CulturalEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CulturalEvent> */
class CulturalEventFactory extends Factory
{
    protected $model = CulturalEvent::class;

    public function definition(): array
    {
        return [
            'event_name' => fake()->unique()->words(3, true) . ' Fest',
            'category' => fake()->randomElement(CulturalEvent::CATEGORIES),
            'description' => fake()->sentence(),
            'event_date' => now()->addDays(10)->format('Y-m-d'),
            'start_time' => '10:00',
            'end_time' => '14:00',
            'venue' => 'Main Hall',
            'capacity' => 10,
            'organizer_name' => 'Test Organizer',
            'contact_email' => 'org@example.com',
            'contact_number' => '9876543210',
            'status' => 'Upcoming',
        ];
    }

    /** Workflow columns are guarded from mass assignment, so they are set via afterMaking. */
    public function configure(): static
    {
        return $this->afterMaking(function (CulturalEvent $event) {
            $event->approval_status ??= ApprovalStatus::Approved;
        });
    }

    public function approved(): static
    {
        return $this->afterMaking(fn (CulturalEvent $e) => $e->approval_status = ApprovalStatus::Approved);
    }

    public function pending(): static
    {
        return $this->afterMaking(fn (CulturalEvent $e) => $e->approval_status = ApprovalStatus::Pending);
    }

    public function rejected(): static
    {
        return $this->afterMaking(function (CulturalEvent $e) {
            $e->approval_status = ApprovalStatus::Rejected;
            $e->rejection_reason = 'Needs a different venue.';
        });
    }

    public function ownedBy(User $user): static
    {
        return $this->afterMaking(fn (CulturalEvent $e) => $e->organizer_id = $user->id);
    }

    public function capacity(int $capacity): static
    {
        return $this->state(fn () => ['capacity' => $capacity]);
    }

    public function startingAt(\DateTimeInterface $start, int $hours = 2): static
    {
        return $this->state(fn () => [
            'event_date' => $start->format('Y-m-d'),
            'start_time' => $start->format('H:i'),
            'end_time' => (clone \Illuminate\Support\Carbon::instance($start))->addHours($hours)->format('H:i'),
        ]);
    }
}
