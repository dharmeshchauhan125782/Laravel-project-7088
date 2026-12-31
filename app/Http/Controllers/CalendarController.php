<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;
use App\Enums\RegistrationStatus;
use App\Models\CulturalEvent;
use App\Models\Registration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        return view('calendar.index', [
            'categories' => CulturalEvent::CATEGORIES,
            'statuses' => CulturalEvent::STATUSES,
            'approvals' => ApprovalStatus::cases(),
        ]);
    }

    /** JSON feed consumed by FullCalendar. Scoped strictly by authenticated role. */
    public function events(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = CulturalEvent::query()
            ->withSeatCounts()
            ->with('organizer:id,name')
            ->category($request->query('category'))
            ->status($request->query('status'));

        if ($user->isAdmin()) {
            $query->approvalStatus($request->query('approval'));
        } elseif ($user->isOrganizer()) {
            // Organizers only ever see their own events in their calendar.
            $query->where('organizer_id', $user->id)
                  ->approvalStatus($request->query('approval'));
        } else {
            // Students only ever see approved public events.
            $query->approved();
        }

        // Optional date window sent by FullCalendar.
        if (filled($request->query('start'))) {
            try {
                $start = Carbon::parse($request->query('start'))->subDay()->toDateString();
                $query->whereDate('event_date', '>=', $start);
            } catch (\Throwable) {
                // ignore malformed date
            }
        }
        if (filled($request->query('end'))) {
            try {
                $end = Carbon::parse($request->query('end'))->addDay()->toDateString();
                $query->whereDate('event_date', '<=', $end);
            } catch (\Throwable) {
                // ignore malformed date
            }
        }

        // Student registrations map for identifying registered events.
        $myRegs = collect();
        if ($user->isStudent()) {
            $myRegs = Registration::query()
                ->where('user_id', $user->id)
                ->where('status', '!=', RegistrationStatus::Cancelled->value)
                ->get()
                ->keyBy('cultural_event_id');

            if ($request->boolean('registered')) {
                $query->whereIn('id', $myRegs->keys());
            }
        }

        $events = $query->orderBy('event_date')->orderBy('start_time')->get();

        $payload = $events->map(function (CulturalEvent $event) use ($user, $myRegs) {
            /** @var Registration|null $reg */
            $reg = $user->isStudent() ? $myRegs->get($event->id) : null;
            $colors = $this->colorsFor($event, $reg);

            $startIso = $event->event_date->format('Y-m-d') . 'T' . $event->start_time_input . ':00';
            $endIso = $event->event_date->format('Y-m-d') . 'T' . $event->end_time_input . ':00';

            return [
                'id' => $event->id,
                'title' => ($reg && $reg->isConfirmed() ? '✓ ' : '') . $event->event_name,
                'start' => $startIso,
                'end' => $endIso,
                'backgroundColor' => $colors['bg'],
                'borderColor' => $colors['border'],
                'textColor' => $colors['text'],
                'extendedProps' => [
                    'event_name' => $event->event_name,
                    'category' => $event->category,
                    'status' => $event->status,
                    'status_class' => $event->status_class,
                    'approval_status' => $event->approval_status->value,
                    'approval_label' => $event->approval_status->label(),
                    'approval_class' => $event->approval_class,
                    'date_label' => $event->event_date_label,
                    'time_label' => $event->start_time_label . ' – ' . $event->end_time_label,
                    'venue' => $event->venue,
                    'organizer_name' => $event->organizer_name,
                    'capacity' => (int) $event->capacity,
                    'seats_taken' => $event->seats_taken,
                    'waitlist_count' => $event->waitlist_count,
                    'seats_left' => $event->seats_left,
                    'poster_url' => $event->poster_url,
                    'url' => route('events.show', $event),
                    'attendees_url' => $user->can('manageAttendance', $event) ? route('events.attendees', $event) : null,
                    'is_registered' => $reg !== null,
                    'registration_status' => $reg?->status?->value,
                    'registration_label' => $reg ? ($reg->hasAttended() ? 'Attended' : ($reg->isConfirmed() ? 'Registered' : 'Waitlisted')) : null,
                    'ticket_url' => ($reg && $reg->isConfirmed()) ? route('registrations.show', $reg) : null,
                ],
            ];
        })->values();

        return response()->json($payload);
    }

    /** @return array{bg: string, border: string, text: string} */
    private function colorsFor(CulturalEvent $event, ?Registration $reg): array
    {
        if ($reg && $reg->isConfirmed()) {
            return ['bg' => '#06b6d4', 'border' => '#0891b2', 'text' => '#ffffff'];
        }
        if ($reg && $reg->isWaitlisted()) {
            return ['bg' => '#d97706', 'border' => '#b45309', 'text' => '#ffffff'];
        }

        if ($event->approval_status === ApprovalStatus::Pending) {
            return ['bg' => '#d97706', 'border' => '#b45309', 'text' => '#ffffff'];
        }
        if ($event->approval_status === ApprovalStatus::Rejected) {
            return ['bg' => '#e11d48', 'border' => '#be123c', 'text' => '#ffffff'];
        }

        return match ($event->status) {
            'Completed' => ['bg' => '#059669', 'border' => '#047857', 'text' => '#ffffff'],
            'Cancelled' => ['bg' => '#dc2626', 'border' => '#b91c1c', 'text' => '#ffffff'],
            default => ['bg' => '#4f46e5', 'border' => '#4338ca', 'text' => '#ffffff'],
        };
    }
}
