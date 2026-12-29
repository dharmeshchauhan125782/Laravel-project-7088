<?php

namespace App\Console\Commands;

use App\Models\CulturalEvent;
use Illuminate\Console\Command;

class CompleteFinishedEvents extends Command
{
    protected $signature = 'events:complete-finished';

    protected $description = 'Mark upcoming events whose end time has passed as Completed';

    public function handle(): int
    {
        $count = 0;

        CulturalEvent::where('status', 'Upcoming')
            ->where('event_date', '<=', now()->toDateString())
            ->each(function (CulturalEvent $event) use (&$count) {
                if ($event->ends_at->isPast()) {
                    $event->forceFill(['status' => 'Completed'])->save();
                    $count++;
                }
            });

        $this->info("{$count} event(s) marked as Completed.");

        return self::SUCCESS;
    }
}
