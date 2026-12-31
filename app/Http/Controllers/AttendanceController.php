<?php

namespace App\Http\Controllers;

use App\Enums\RegistrationStatus;
use App\Exceptions\RegistrationException;
use App\Http\Requests\ScanRequest;
use App\Models\CulturalEvent;
use App\Services\ActivityLogger;
use App\Services\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** QR scanner screen + JSON endpoint it posts scanned codes to. */
class AttendanceController extends Controller
{
    public function __construct(private RegistrationService $service)
    {
    }

    public function index(Request $request): View
    {
        $events = CulturalEvent::query()
            ->manageableBy($request->user())
            ->approved()
            ->where('status', '!=', 'Cancelled')
            ->where('event_date', '>=', now()->subDays(1)->toDateString())
            ->withSeatCounts()
            ->orderBy('event_date')->orderBy('start_time')
            ->get();

        $selected = $events->firstWhere('id', (int) $request->query('event'))
            ?? $events->first(fn (CulturalEvent $e) => $e->isCheckInOpen());

        return view('attendance.scan', compact('events', 'selected'));
    }

    public function scan(ScanRequest $request): JsonResponse
    {
        try {
            $registration = $this->service->checkInByToken(
                $request->validated('token'),
                $request->user(),
                $request->validated('event_id'),
            );
        } catch (RegistrationException $e) {
            return response()->json([
                'ok' => false,
                'reason' => $e->reason,
                'message' => $e->getMessage(),
            ], $e->httpStatus);
        }

        $event = $registration->event;

        ActivityLogger::log('attendance.scanned', 'attendance', "Checked in {$registration->user->name} via QR for \"{$event->event_name}\".", $registration, $request->user());

        return response()->json([
            'ok' => true,
            'reason' => 'checked_in',
            'message' => "{$registration->user->name} checked in.",
            'attendee' => $registration->user->name,
            'event' => $event->event_name,
            'time' => $registration->attended_at->format('h:i A'),
            'checked_in' => $event->registrations()->whereNotNull('attended_at')->count(),
            'total' => $event->registrations()->where('status', RegistrationStatus::Confirmed->value)->count(),
        ]);
    }
}
