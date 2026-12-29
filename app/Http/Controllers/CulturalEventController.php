<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\CulturalEventRequest;
use App\Models\CulturalEvent;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CulturalEventController extends Controller
{
    public function __construct(private RegistrationService $registrations)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        $events = CulturalEvent::query()
            ->visibleTo($user)
            ->withSeatCounts()
            ->search($request->query('search'))
            ->category($request->query('category'))
            ->status($request->query('status'))
            ->onDate($request->query('date'))
            ->when($user?->isStaff(), fn ($q) => $q->approvalStatus($request->query('approval')))
            ->when($user?->isOrganizer() && $request->boolean('mine'), fn ($q) => $q->where('organizer_id', $user->id))
            ->orderByDesc('event_date')
            ->orderBy('start_time')
            ->paginate(10)
            ->withQueryString(); // keeps search + filters while paging

        return view('events.index', [
            'events'     => $events,
            'categories' => CulturalEvent::CATEGORIES,
            'statuses'   => CulturalEvent::STATUSES,
            'approvals'  => ApprovalStatus::cases(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', CulturalEvent::class);

        return view('events.create', [
            'event'      => new CulturalEvent([
                'status' => 'Upcoming',
                'capacity' => config('events.default_capacity'),
                'organizer_name' => auth()->user()->name,
                'contact_email' => auth()->user()->email,
            ]),
            'categories' => CulturalEvent::CATEGORIES,
            'statuses'   => CulturalEvent::STATUSES,
        ]);
    }

    public function store(CulturalEventRequest $request): RedirectResponse
    {
        $user = $request->user();

        $event = new CulturalEvent($request->validated());
        $event->organizer_id = $user->id;

        if ($user->isAdmin()) {
            // Admins publish immediately.
            $event->approval_status = ApprovalStatus::Approved;
            $event->reviewed_by = $user->id;
            $event->reviewed_at = now();
        } else {
            $event->approval_status = ApprovalStatus::Pending;
        }
        $event->save();

        return redirect()
            ->route('events.index')
            ->with('success', $user->isAdmin()
                ? "Event \"{$event->event_name}\" was added and published."
                : "Event \"{$event->event_name}\" was submitted for approval. Students will see it once an admin approves it.");
    }

    public function show(Request $request, CulturalEvent $event): View
    {
        // Unpublished events look like they do not exist to people who may not see them.
        abort_unless(Gate::forUser($request->user())->allows('view', $event), 404);

        $event->loadCount([
            'registrations as confirmed_count' => fn ($q) => $q->where('status', RegistrationStatus::Confirmed->value),
            'registrations as waitlisted_count' => fn ($q) => $q->where('status', RegistrationStatus::Waitlisted->value),
            'registrations as attended_count' => fn ($q) => $q->whereNotNull('attended_at'),
        ])->load('organizer', 'reviewer');

        $registration = $request->user()?->isStudent()
            ? $event->registrations()->where('user_id', $request->user()->id)->first()
            : null;

        return view('events.show', compact('event', 'registration'));
    }

    public function edit(CulturalEvent $event): View
    {
        $this->authorize('update', $event);

        return view('events.edit', [
            'event'      => $event,
            'categories' => CulturalEvent::CATEGORIES,
            'statuses'   => CulturalEvent::STATUSES,
        ]);
    }

    public function update(CulturalEventRequest $request, CulturalEvent $event): RedirectResponse
    {
        $user = $request->user();
        $before = $this->material($event->only(CulturalEvent::MATERIAL_FIELDS));

        $event->fill($request->validated());
        $sentForReview = false;

        // An organizer cannot get an event approved and then quietly change it:
        // edits to published details (or fixing a rejected event) go back to the admin.
        if (! $user->isAdmin()) {
            $changed = $before !== $this->material($event->only(CulturalEvent::MATERIAL_FIELDS));
            $needsReview = match ($event->approval_status) {
                ApprovalStatus::Approved => $changed,
                ApprovalStatus::Rejected => $changed || $event->isDirty(),
                default => false,
            };

            if ($needsReview) {
                $event->approval_status = ApprovalStatus::Pending;
                $event->reviewed_by = null;
                $event->reviewed_at = null;
                $event->rejection_reason = null;
                $sentForReview = true;
            }
        }

        $event->save();

        // More seats (or a freed-up event) may let waitlisted students in.
        $promoted = $this->registrations->syncWaitlist($event);

        $message = "Event \"{$event->event_name}\" was updated.";
        if ($sentForReview) {
            $message .= ' Your changes were sent to an admin for approval; the event is hidden from students until then.';
        }
        if ($promoted->isNotEmpty()) {
            $message .= " {$promoted->count()} " . str('student')->plural($promoted->count()) . ' moved off the waitlist.';
        }

        return redirect()->route('events.index')->with('success', $message);
    }

    public function destroy(CulturalEvent $event): RedirectResponse
    {
        $this->authorize('delete', $event);

        $name = $event->event_name;
        $event->delete(); // registrations are removed by the foreign-key cascade

        return redirect()
            ->route('events.index')
            ->with('success', "Event \"{$name}\" was deleted.");
    }

    /** Normalise values so "19:00" and "19:00:00" or Carbon vs string compare equal. */
    private function material(array $values): array
    {
        return [
            trim((string) $values['event_name']),
            $values['category'],
            trim((string) $values['description']),
            $values['event_date'] instanceof \DateTimeInterface ? $values['event_date']->format('Y-m-d') : substr((string) $values['event_date'], 0, 10),
            substr((string) $values['start_time'], 0, 5),
            substr((string) $values['end_time'], 0, 5),
            trim((string) $values['venue']),
        ];
    }
}
