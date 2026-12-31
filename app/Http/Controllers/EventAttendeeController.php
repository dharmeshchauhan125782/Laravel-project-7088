<?php

namespace App\Http\Controllers;

use App\Enums\RegistrationStatus;
use App\Exceptions\RegistrationException;
use App\Models\CulturalEvent;
use App\Models\Registration;
use App\Services\ActivityLogger;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Roster for one event: attendees, waitlist, manual attendance, CSV export. */
class EventAttendeeController extends Controller
{
    public function __construct(private RegistrationService $service)
    {
    }

    public function index(CulturalEvent $event): View
    {
        $this->authorize('manageAttendance', $event);

        $registrations = $event->registrations()->with(['user', 'checkedInBy'])
            ->where('status', '!=', RegistrationStatus::Cancelled->value)
            ->orderByRaw("CASE status WHEN 'confirmed' THEN 0 ELSE 1 END")
            ->orderBy('waitlisted_at')->orderBy('id')
            ->get();

        $confirmed = $registrations->where('status', RegistrationStatus::Confirmed);
        $waitlist = $registrations->where('status', RegistrationStatus::Waitlisted)->values();

        return view('attendees.index', [
            'event' => $event,
            'confirmed' => $confirmed->values(),
            'waitlist' => $waitlist,
            'attendedCount' => $confirmed->filter->hasAttended()->count(),
            'cancelledCount' => $event->registrations()->where('status', RegistrationStatus::Cancelled->value)->count(),
        ]);
    }

    /** Manual check-in / undo (for people whose phone battery died). */
    public function attendance(Request $request, CulturalEvent $event, Registration $registration): RedirectResponse
    {
        $this->authorize('manageAttendance', $event);
        abort_unless($registration->cultural_event_id === $event->id, 404);

        $request->validate(['attended' => ['required', 'boolean']]);

        try {
            if ($request->boolean('attended')) {
                $registration->setRelation('event', $event)->loadMissing('user');
                $this->service->markAttended($registration, $request->user());
                ActivityLogger::log('attendance.marked', 'attendance', "Marked {$registration->user->name} as attended for \"{$event->event_name}\".", $registration, $request->user());
                $message = "{$registration->user->name} was marked as attended.";
            } else {
                $registration->loadMissing('user');
                $this->service->undoAttendance($registration);
                ActivityLogger::log('attendance.undone', 'attendance', "Reset attendance for {$registration->user->name} on \"{$event->event_name}\".", $registration, $request->user());
                $message = 'Attendance was reset.';
            }
        } catch (RegistrationException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }

    public function export(CulturalEvent $event): StreamedResponse
    {
        $this->authorize('manageAttendance', $event);

        $rows = $event->registrations()->with('user')->orderBy('id')->cursor();
        $filename = 'attendees-' . str($event->event_name)->slug() . '-' . now()->format('Ymd') . '.csv';

        // Prevent spreadsheet formula injection from user-controlled names.
        $safe = fn (?string $v) => $v !== null && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;

        return response()->streamDownload(function () use ($rows, $safe) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Name', 'Email', 'Status', 'Registered at', 'Waitlist promoted at', 'Attended at']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $safe($r->user->name), $safe($r->user->email), $r->status->value,
                    $r->created_at?->format('Y-m-d H:i'), $r->promoted_at?->format('Y-m-d H:i'), $r->attended_at?->format('Y-m-d H:i'),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
