<?php

namespace App\Http\Controllers;

use App\Enums\RegistrationStatus;
use App\Http\Requests\FeedbackRequest;
use App\Models\CulturalEvent;
use App\Models\EventFeedback;
use App\Services\ActivityLogger;
use App\Services\FeedbackService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeedbackController extends Controller
{
    public function __construct(private FeedbackService $service)
    {
    }

    /* ---------------------------------------------------------------- Student */

    public function studentIndex(Request $request): View
    {
        $user = $request->user();

        $myFeedback = $user->feedback()
            ->with('event:id,event_name,category,event_date,venue,status')
            ->latest()
            ->get();

        $reviewedEventIds = $myFeedback->pluck('cultural_event_id')->all();

        // Attended events that have completed and are waiting for feedback.
        $pendingEvents = $user->registrations()
            ->with('event')
            ->where('status', RegistrationStatus::Confirmed->value)
            ->whereNotNull('attended_at')
            ->whereNotIn('cultural_event_id', $reviewedEventIds)
            ->get()
            ->filter(fn ($reg) => $reg->event && $reg->event->isApproved() && $reg->event->isCompleted())
            ->values();

        return view('feedback.student-index', compact('pendingEvents', 'myFeedback'));
    }

    public function create(Request $request, CulturalEvent $event): View
    {
        $this->authorize('create', [EventFeedback::class, $event]);

        return view('feedback.form', [
            'event' => $event,
            'feedback' => new EventFeedback(),
            'isEdit' => false,
        ]);
    }

    public function store(FeedbackRequest $request, CulturalEvent $event): RedirectResponse
    {
        $this->authorize('create', [EventFeedback::class, $event]);

        $registration = $event->registrations()
            ->where('user_id', $request->user()->id)
            ->where('status', RegistrationStatus::Confirmed->value)
            ->whereNotNull('attended_at')
            ->firstOrFail();

        $feedback = new EventFeedback($request->validated());
        $feedback->cultural_event_id = $event->id;
        $feedback->registration_id = $registration->id;
        $feedback->user_id = $request->user()->id;
        $feedback->save();

        ActivityLogger::log(
            'feedback.submitted',
            'feedback',
            "Submitted {$feedback->overall_rating}-star feedback for \"{$event->event_name}\".",
            $feedback,
            $request->user()
        );

        return redirect()->route('student.feedback.index')
            ->with('success', "Thank you! Your feedback for \"{$event->event_name}\" has been submitted.");
    }

    public function edit(EventFeedback $feedback): View
    {
        $this->authorize('update', $feedback);
        $feedback->load('event');

        return view('feedback.form', [
            'event' => $feedback->event,
            'feedback' => $feedback,
            'isEdit' => true,
        ]);
    }

    public function update(FeedbackRequest $request, EventFeedback $feedback): RedirectResponse
    {
        $this->authorize('update', $feedback);

        $feedback->fill($request->validated());
        $feedback->save();

        ActivityLogger::log(
            'feedback.updated',
            'feedback',
            "Updated feedback ({$feedback->overall_rating} stars) for \"{$feedback->event->event_name}\".",
            $feedback,
            $request->user()
        );

        return redirect()->route('student.feedback.index')
            ->with('success', 'Your review was updated.');
    }

    /* ---------------------------------------------------------------- Organizer */

    public function organizerIndex(Request $request): View
    {
        $organizer = $request->user();
        $myEvents = CulturalEvent::query()
            ->where('organizer_id', $organizer->id)
            ->orderByDesc('event_date')
            ->get(['id', 'event_name', 'event_date']);

        $baseQuery = $this->service->scopeVisibleForOrganizer($organizer->id);

        if (filled($request->query('event_id'))) {
            $eventId = (int) $request->query('event_id');
            abort_unless($myEvents->contains('id', $eventId), 403, 'You can only view feedback for your own events.');
            $baseQuery->where('cultural_event_id', $eventId);
        }

        $stats = $this->service->stats(clone $baseQuery);

        $sentiment = $request->query('sentiment');
        $reviews = (clone $baseQuery)
            ->with(['event:id,event_name,event_date,category', 'user:id,name'])
            ->rating($request->query('rating'))
            ->when($sentiment === 'positive', fn ($q) => $q->where('overall_rating', '>=', 4))
            ->when($sentiment === 'negative', fn ($q) => $q->where('overall_rating', '<=', 2))
            ->when($sentiment === 'neutral', fn ($q) => $q->where('overall_rating', 3))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        ActivityLogger::log(
            'feedback.viewed',
            'feedback',
            'Viewed event feedback analytics.',
            null,
            $organizer
        );

        return view('feedback.organizer-index', compact('myEvents', 'stats', 'reviews'));
    }

    /* ---------------------------------------------------------------- Admin */

    public function adminIndex(Request $request): View
    {
        $allQuery = EventFeedback::query();
        $stats = $this->service->stats(clone $allQuery);
        $hiddenCount = (clone $allQuery)->where('is_hidden', true)->count();

        $reviews = EventFeedback::query()
            ->with(['event:id,event_name,event_date,organizer_name', 'user:id,name,email', 'moderator:id,name'])
            ->search($request->query('search'))
            ->rating($request->query('rating'))
            ->when(filled($request->query('event_id')), fn ($q) => $q->where('cultural_event_id', (int) $request->query('event_id')))
            ->when($request->query('visibility') === 'visible', fn ($q) => $q->where('is_hidden', false))
            ->when($request->query('visibility') === 'hidden', fn ($q) => $q->where('is_hidden', true))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $events = CulturalEvent::query()->orderBy('event_name')->get(['id', 'event_name']);

        return view('feedback.admin-index', compact('stats', 'hiddenCount', 'reviews', 'events'));
    }

    public function moderate(Request $request, EventFeedback $feedback): RedirectResponse
    {
        $this->authorize('moderate', $feedback);

        $data = $request->validate([
            'action' => ['required', 'in:hide,restore'],
            'moderation_reason' => ['required_if:action,hide', 'nullable', 'string', 'min:5', 'max:500'],
        ]);

        $feedback->loadMissing('event');
        $hide = $data['action'] === 'hide';

        $feedback->forceFill([
            'is_hidden' => $hide,
            'moderated_by' => $request->user()->id,
            'moderated_at' => now(),
            'moderation_reason' => $hide ? trim((string) $data['moderation_reason']) : null,
        ])->save();

        ActivityLogger::log(
            $hide ? 'feedback.hidden' : 'feedback.restored',
            'feedback',
            ($hide ? 'Hidden' : 'Restored') . " feedback #{$feedback->id} for \"{$feedback->event->event_name}\"." . ($hide ? " Reason: {$feedback->moderation_reason}" : ''),
            $feedback,
            $request->user()
        );

        return back()->with('success', $hide ? 'Review has been hidden from organizers.' : 'Review has been restored.');
    }
}
