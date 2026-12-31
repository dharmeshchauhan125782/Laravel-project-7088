<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\RegistrationStatus;
use App\Models\CulturalEvent;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * All dashboard numbers. Admins see every event; organizers only their own.
 *
 * Definition used by every chart: "registrations made in the selected period".
 * The period filter (days) applies to registrations.created_at; an optional category
 * narrows the events considered.
 */
class AnalyticsService
{
    public function __construct(private User $user, private ?int $days = 30, private ?string $category = null)
    {
    }

    public function all(): array
    {
        return [
            'filters' => ['days' => $this->days ?? 0, 'category' => $this->category],
            'kpis' => $this->kpis(),
            'timeline' => $this->timeline(),
            'popular' => $this->popularEvents(),
            'attendance' => $this->attendanceByEvent(),
            'categories' => $this->categoryStats(),
            'generated_at' => now()->format('d M Y, h:i A'),
        ];
    }

    /** Registrations restricted to the events this user may see + the active filters. */
    private function registrations(): Builder
    {
        return Registration::query()
            ->whereIn('registrations.cultural_event_id', $this->eventIds())
            ->when($this->days, fn (Builder $q) => $q->where('registrations.created_at', '>=', now()->subDays($this->days - 1)->startOfDay()));
    }

    private function events(): Builder
    {
        return CulturalEvent::query()
            ->manageableBy($this->user)
            ->when($this->category, fn (Builder $q) => $q->where('category', $this->category));
    }

    private function eventIds(): \Illuminate\Database\Query\Builder
    {
        return $this->events()->select('cultural_events.id')->toBase();
    }

    public function kpis(): array
    {
        $r = $this->registrations()->selectRaw(
            "SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed,
             SUM(CASE WHEN status = 'waitlisted' THEN 1 ELSE 0 END) AS waitlisted,
             SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled,
             SUM(CASE WHEN attended_at IS NOT NULL THEN 1 ELSE 0 END) AS attended"
        )->first();

        $confirmed = (int) $r->confirmed;
        $attended = (int) $r->attended;

        $events = $this->events()
            ->selectRaw("COUNT(*) AS total,
                SUM(CASE WHEN approval_status = ? THEN 1 ELSE 0 END) AS approved,
                SUM(CASE WHEN approval_status = ? THEN 1 ELSE 0 END) AS pending", [ApprovalStatus::Approved->value, ApprovalStatus::Pending->value])
            ->first();

        return [
            'events' => (int) $events->total,
            'approved_events' => (int) $events->approved,
            'pending_events' => (int) $events->pending,
            'registrations' => $confirmed,
            'waitlisted' => (int) $r->waitlisted,
            'cancelled' => (int) $r->cancelled,
            'attended' => $attended,
            'attendance_rate' => $confirmed > 0 ? round($attended / $confirmed * 100, 1) : 0,
        ];
    }

    /** New registrations and check-ins per day, with zero-filled gaps. */
    public function timeline(): array
    {
        $days = $this->days ?: 90;
        $start = now()->subDays($days - 1)->startOfDay();

        $made = $this->registrations()
            ->where('registrations.created_at', '>=', $start)
            ->where('status', '!=', RegistrationStatus::Cancelled->value)
            ->selectRaw('DATE(registrations.created_at) AS d, COUNT(*) AS c')
            ->groupBy('d')->pluck('c', 'd');

        $checked = Registration::query()
            ->whereIn('registrations.cultural_event_id', $this->eventIds())
            ->where('attended_at', '>=', $start)
            ->selectRaw('DATE(attended_at) AS d, COUNT(*) AS c')
            ->groupBy('d')->pluck('c', 'd');

        $labels = $registered = $attended = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $start->copy()->addDays($i);
            $key = $day->format('Y-m-d');
            $labels[] = $day->format('d M');
            $registered[] = (int) ($made[$key] ?? 0);
            $attended[] = (int) ($checked[$key] ?? 0);
        }

        return compact('labels', 'registered', 'attended');
    }

    /** Top events by confirmed registrations. */
    public function popularEvents(int $limit = 8): array
    {
        $rows = $this->perEvent()
            ->orderByDesc('confirmed')->orderBy('cultural_events.event_name')
            ->limit($limit)->get();

        return [
            'ids' => $rows->pluck('id'),
            'labels' => $rows->pluck('event_name')->map(fn ($n) => mb_strimwidth($n, 0, 28, '…')),
            'full_names' => $rows->pluck('event_name'),
            'confirmed' => $rows->pluck('confirmed')->map(fn ($v) => (int) $v),
            'waitlisted' => $rows->pluck('waitlisted')->map(fn ($v) => (int) $v),
            'capacity' => $rows->pluck('capacity')->map(fn ($v) => (int) $v),
        ];
    }

    /** Registered vs attended for the most recent events that have confirmed registrations. */
    public function attendanceByEvent(int $limit = 10): array
    {
        $rows = $this->perEvent()
            ->having('confirmed', '>', 0)
            ->orderByDesc('cultural_events.event_date')->orderByDesc('cultural_events.id')
            ->limit($limit)->get()->reverse()->values();

        return [
            'ids' => $rows->pluck('id'),
            'labels' => $rows->pluck('event_name')->map(fn ($n) => mb_strimwidth($n, 0, 22, '…')),
            'full_names' => $rows->pluck('event_name'),
            'registered' => $rows->pluck('confirmed')->map(fn ($v) => (int) $v),
            'attended' => $rows->pluck('attended')->map(fn ($v) => (int) $v),
        ];
    }

    public function categoryStats(): array
    {
        $rows = $this->events()
            ->leftJoin('registrations', function ($join) {
                $join->on('registrations.cultural_event_id', '=', 'cultural_events.id');
                if ($this->days) {
                    $join->where('registrations.created_at', '>=', now()->subDays($this->days - 1)->startOfDay());
                }
            })
            ->selectRaw(
                "cultural_events.category AS category,
                 COUNT(DISTINCT cultural_events.id) AS events,
                 SUM(CASE WHEN registrations.status = 'confirmed' THEN 1 ELSE 0 END) AS registrations,
                 SUM(CASE WHEN registrations.attended_at IS NOT NULL THEN 1 ELSE 0 END) AS attended"
            )
            ->groupBy('cultural_events.category')
            ->orderByDesc('registrations')->orderBy('cultural_events.category')
            ->get();

        return [
            'labels' => $rows->pluck('category'),
            'events' => $rows->pluck('events')->map(fn ($v) => (int) $v),
            'registrations' => $rows->pluck('registrations')->map(fn ($v) => (int) $v),
            'attended' => $rows->pluck('attended')->map(fn ($v) => (int) $v),
            'attendance_rate' => $rows->map(fn ($r) => $r->registrations > 0 ? round($r->attended / $r->registrations * 100, 1) : 0),
        ];
    }

    /** One row per event with confirmed / waitlisted / attended counts. */
    private function perEvent(): Builder
    {
        return $this->events()
            ->join('registrations', function ($join) {
                $join->on('registrations.cultural_event_id', '=', 'cultural_events.id');
                if ($this->days) {
                    $join->where('registrations.created_at', '>=', now()->subDays($this->days - 1)->startOfDay());
                }
            })
            ->selectRaw(
                "cultural_events.id, cultural_events.event_name, cultural_events.capacity,
                 SUM(CASE WHEN registrations.status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed,
                 SUM(CASE WHEN registrations.status = 'waitlisted' THEN 1 ELSE 0 END) AS waitlisted,
                 SUM(CASE WHEN registrations.attended_at IS NOT NULL THEN 1 ELSE 0 END) AS attended"
            )
            ->groupBy('cultural_events.id', 'cultural_events.event_name', 'cultural_events.capacity', 'cultural_events.event_date');
    }
}
