<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;
use App\Http\Requests\RejectEventRequest;
use App\Models\CulturalEvent;
use App\Services\ActivityLogger;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $filter = ApprovalStatus::tryFrom((string) $request->query('status', 'pending')) ?? ApprovalStatus::Pending;

        // Admins see all events; organizers only see their own.
        $mine = CulturalEvent::query()->manageableBy($request->user());

        $events = (clone $mine)
            ->with(['organizer', 'reviewer'])
            ->where('approval_status', $filter->value)
            ->orderBy($filter === ApprovalStatus::Pending ? 'created_at' : 'reviewed_at', $filter === ApprovalStatus::Pending ? 'asc' : 'desc')
            ->paginate(10)
            ->withQueryString();

        $counts = (clone $mine)->selectRaw('approval_status, COUNT(*) AS c')->groupBy('approval_status')->pluck('c', 'approval_status');

        return view('approvals.index', compact('events', 'filter', 'counts'));
    }

    public function approve(Request $request, CulturalEvent $event, RegistrationService $registrations): RedirectResponse
    {
        $this->authorize('review', $event);

        $event->forceFill([
            'approval_status' => ApprovalStatus::Approved,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'rejection_reason' => null,
        ])->save();

        // Registrations queued while an edited event was awaiting re-approval can now be seated.
        $registrations->syncWaitlist($event);
        $this->notifyOrganizer($event);

        ActivityLogger::log('event.approved', 'events', "Approved and published event \"{$event->event_name}\".", $event, $request->user());

        return back()->with('success', "\"{$event->event_name}\" was approved and is now published.");
    }

    public function reject(RejectEventRequest $request, CulturalEvent $event): RedirectResponse
    {
        $this->authorize('review', $event);

        $event->forceFill([
            'approval_status' => ApprovalStatus::Rejected,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'rejection_reason' => $request->validated('rejection_reason'),
        ])->save();

        $this->notifyOrganizer($event);

        ActivityLogger::log('event.rejected', 'events', "Rejected event \"{$event->event_name}\".", $event, $request->user());

        return back()->with('success', "\"{$event->event_name}\" was rejected and hidden from students.");
    }

    private function notifyOrganizer(CulturalEvent $event): void
    {
        try {
            $event->organizer?->notify(new \App\Notifications\EventReviewed($event));
        } catch (\Throwable $e) {
            report($e); // the decision is saved even if the e-mail cannot be sent
        }
    }
}
