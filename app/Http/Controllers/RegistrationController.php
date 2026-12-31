<?php

namespace App\Http\Controllers;

use App\Enums\RegistrationStatus;
use App\Exceptions\RegistrationException;
use App\Models\CulturalEvent;
use App\Models\Registration;
use App\Services\ActivityLogger;
use App\Services\QrCodeGenerator;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function __construct(private RegistrationService $service)
    {
    }

    /** "My registrations" for the logged-in student. */
    public function index(Request $request): View
    {
        $registrations = $request->user()->registrations()
            ->with('event')
            ->orderByDesc('created_at')
            ->get();

        $upcoming = $registrations->filter(fn (Registration $r) => ! $r->isCancelled() && $r->event->ends_at->isFuture())
            ->sortBy(fn (Registration $r) => $r->event->starts_at)->values();
        $past = $registrations->reject(fn (Registration $r) => $upcoming->contains($r))->values();

        return view('registrations.index', compact('upcoming', 'past'));
    }

    public function store(Request $request, CulturalEvent $event): RedirectResponse
    {
        $this->authorize('register', $event);
        abort_unless($request->user()->can('view', $event), 404);

        try {
            $registration = $this->service->register($request->user(), $event);
        } catch (RegistrationException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($registration->isWaitlisted()) {
            ActivityLogger::log('registration.waitlisted', 'registrations', "Joined waitlist (#{$registration->waitlist_position}) for \"{$event->event_name}\".", $registration, $request->user());

            return redirect()->route('events.show', $event)->with(
                'success',
                "This event is full, so you were added to the waitlist at position #{$registration->waitlist_position}. We will confirm you automatically if a seat opens up."
            );
        }

        ActivityLogger::log('registration.created', 'registrations', "Registered for \"{$event->event_name}\".", $registration, $request->user());

        return redirect()->route('registrations.show', $registration)
            ->with('success', "You are registered for \"{$event->event_name}\". Show the QR code below at the entrance.");
    }

    public function show(Registration $registration, QrCodeGenerator $qr): View
    {
        $this->authorize('view', $registration);
        $registration->load('event', 'user');

        // Only a confirmed seat has a usable QR code (cancelled / waitlisted tickets show none).
        $svg = $registration->isConfirmed() && $registration->qr_payload ? $qr->svg($registration->qr_payload) : null;

        return view('registrations.show', compact('registration', 'svg'));
    }

    /** Raw SVG for download / printing. */
    public function qr(Registration $registration, QrCodeGenerator $qr): Response
    {
        $this->authorize('view', $registration);
        abort_unless($registration->isConfirmed() && $registration->qr_payload, 404);

        return response($qr->svg($registration->qr_payload, 512), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'inline; filename="ticket-' . $registration->ticket_code . '.svg"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function destroy(Request $request, Registration $registration): RedirectResponse
    {
        $this->authorize('cancel', $registration);

        $ownCancellation = $registration->user_id === $request->user()->id;
        $wasWaitlisted = $registration->status === RegistrationStatus::Waitlisted;

        try {
            $registration->loadMissing('event', 'user');
            $promoted = $this->service->cancel($registration, byStaff: ! $ownCancellation);
        } catch (RegistrationException $e) {
            return back()->with('error', $e->getMessage());
        }

        ActivityLogger::log(
            'registration.cancelled',
            'registrations',
            ($ownCancellation ? 'Cancelled registration' : "Removed {$registration->user->name}'s registration") . " for \"{$registration->event->event_name}\".",
            $registration,
            $request->user()
        );

        $message = $ownCancellation
            ? ($wasWaitlisted ? 'You left the waitlist.' : 'Your registration was cancelled.')
            : 'The registration was removed.';
        if ($promoted->isNotEmpty()) {
            $message .= ' The next student on the waitlist was confirmed automatically.';
        }

        return back()->with('success', $message);
    }
}
