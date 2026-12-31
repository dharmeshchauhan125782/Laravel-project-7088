@extends('layouts.app')

@section('title', $event->event_name)

@php
    $user = auth()->user();
    $closedReason = $event->registrationClosedReason();
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $event->event_name }}</h1>
        <p>
            <span class="status-badge {{ $event->status_class }}">{{ $event->status }}</span>
            @unless ($event->isApproved())
                <span class="status-badge {{ $event->approval_class }} ms-1">{{ $event->approval_status->label() }}</span>
            @endunless
            @if ($event->feedback_count > 0)
                <span class="ms-2 small fw-semibold">
                    <i class="bi bi-star-fill text-warning"></i>
                    {{ number_format((float) $avgRating, 1) }} ({{ $event->feedback_count }} {{ Str::plural('review', $event->feedback_count) }})
                </span>
            @endif
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('events.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back to events</a>
        @can('update', $event)
            <a href="{{ route('events.edit', $event) }}" class="btn btn-accent"><i class="bi bi-pencil me-1"></i>Edit event</a>
        @endcan
    </div>
</div>

@if (! $event->isApproved() && $user)
    <div class="alert {{ $event->approval_status->value === 'rejected' ? 'alert-danger' : 'alert-warning' }}" role="alert">
        @if ($event->approval_status->value === 'rejected')
            <strong><i class="bi bi-x-octagon me-1"></i>This event was rejected</strong> and is hidden from students.
            @if ($event->rejection_reason)<div class="mt-1">Reason: {{ $event->rejection_reason }}</div>@endif
            @if ($user->isStaff())<div class="mt-1">Edit and save it to return it to Pending, or approve it directly from the Approval panel or Approvals page.</div>@endif
        @else
            <strong><i class="bi bi-hourglass-split me-1"></i>Waiting for approval.</strong> Students cannot see or register for this event yet.
        @endif
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-8">
        {{-- Event Poster --}}
        @if ($event->hasPoster())
            <div class="poster-hero mb-3" data-bs-toggle="modal" data-bs-target="#posterModal" role="button" tabindex="0" aria-label="Open full-size poster">
                <img src="{{ $event->poster_url }}" alt="Poster for {{ $event->event_name }}">
                <span class="poster-hero-badge"><i class="bi bi-arrows-fullscreen me-1"></i>View full poster</span>
            </div>
            @can('update', $event)
                <div class="d-flex justify-content-end mb-3">
                    <form method="POST" action="{{ route('events.poster.destroy', $event) }}" data-confirm="Remove the poster image from this event?">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i>Remove poster</button>
                    </form>
                </div>
            @endcan
        @elseif ($user?->isAdmin())
            <div class="panel panel-body d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <span class="text-muted"><i class="bi bi-image me-2"></i>No poster has been uploaded for this event yet.</span>
                <a href="{{ route('events.edit', $event) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-upload me-1"></i>Upload poster</a>
            </div>
        @endif

        <div class="panel panel-body">
            <dl class="row detail-list mb-0">
                <dt class="col-sm-3">Event ID</dt><dd class="col-sm-9">{{ $event->id }}</dd>
                <dt class="col-sm-3">Event name</dt><dd class="col-sm-9">{{ $event->event_name }}</dd>
                <dt class="col-sm-3">Category</dt><dd class="col-sm-9">{{ $event->category }}</dd>
                <dt class="col-sm-3">Description</dt><dd class="col-sm-9">{!! $event->description ? nl2br(e($event->description)) : '<span class="text-muted">No description provided.</span>' !!}</dd>
                <dt class="col-sm-3">Date</dt><dd class="col-sm-9">{{ $event->event_date_label }}</dd>
                <dt class="col-sm-3">Start time</dt><dd class="col-sm-9">{{ $event->start_time_label }}</dd>
                <dt class="col-sm-3">End time</dt><dd class="col-sm-9">{{ $event->end_time_label }}</dd>
                <dt class="col-sm-3">Venue</dt><dd class="col-sm-9">{{ $event->venue }}</dd>
                <dt class="col-sm-3">Capacity</dt><dd class="col-sm-9">{{ $event->capacity }} seats</dd>
                <dt class="col-sm-3">Organizer</dt><dd class="col-sm-9">{{ $event->organizer_name }}</dd>
                <dt class="col-sm-3">Contact email</dt><dd class="col-sm-9"><a href="mailto:{{ $event->contact_email }}">{{ $event->contact_email }}</a></dd>
                <dt class="col-sm-3">Contact number</dt><dd class="col-sm-9">{{ $event->contact_number }}</dd>
                <dt class="col-sm-3">Status</dt><dd class="col-sm-9"><span class="status-badge {{ $event->status_class }}">{{ $event->status }}</span></dd>
                @if ($user?->isStaff())
                    <dt class="col-sm-3">Approval</dt>
                    <dd class="col-sm-9">
                        <span class="status-badge {{ $event->approval_class }}">{{ $event->approval_status->label() }}</span>
                        @if ($event->reviewer && $event->reviewed_at)
                            <span class="text-muted small ms-1">by {{ $event->reviewer->name }}, {{ $event->reviewed_at->format('d M Y') }}</span>
                        @endif
                    </dd>
                @endif
                <dt class="col-sm-3">Created at</dt><dd class="col-sm-9">{{ $event->created_at->format('d M Y, h:i A') }}</dd>
                <dt class="col-sm-3">Updated at</dt><dd class="col-sm-9">{{ $event->updated_at->format('d M Y, h:i A') }}</dd>
            </dl>
        </div>
    </div>

    <div class="col-lg-4">
        {{-- ----- Seats + registration ----- --}}
        @if ($event->isApproved() || $user?->isStaff())
        <div class="panel panel-body mb-3">
            <h2 class="h5 mb-3">Seats</h2>
            @include('partials.seat-meter', ['event' => $event])

            @if ($event->waitlist_count > 0)
                <p class="small text-muted mt-2 mb-0"><i class="bi bi-hourglass-split me-1"></i>{{ $event->waitlist_count }} {{ Str::plural('student', $event->waitlist_count) }} on the waitlist</p>
            @endif

            @if ($event->isApproved())
            <hr>
            @guest
                <p class="mb-2">Log in with your student account to register.</p>
                <div class="d-grid gap-2">
                    <a href="{{ route('student.login') }}" class="btn btn-primary">Student Login</a>
                    <a href="{{ route('register') }}" class="btn btn-outline-primary">Create student account</a>
                </div>
            @endguest

            @if ($user?->isStudent())
                @if ($registration && ! $registration->isCancelled())
                    @if ($registration->isConfirmed())
                        <div class="reg-box reg-confirmed">
                            <i class="bi bi-check-circle-fill"></i>
                            <div><strong>{{ $registration->hasAttended() ? 'Attended' : "You're registered" }}</strong>
                                <div class="small">{{ $registration->hasAttended() ? 'Checked in at ' . $registration->attended_at->format('h:i A') : 'Your QR ticket is ready.' }}</div></div>
                        </div>
                        <div class="d-grid gap-2 mt-3">
                            <a href="{{ route('registrations.show', $registration) }}" class="btn btn-primary"><i class="bi bi-qr-code me-1"></i>View QR ticket</a>
                            @if ($registration->hasAttended() && $event->isCompleted())
                                @if ($myFeedback)
                                    <a href="{{ route('student.feedback.index') }}" class="btn btn-outline-primary"><i class="bi bi-star-fill text-warning me-1"></i>View my feedback</a>
                                @else
                                    <a href="{{ route('feedback.create', $event) }}" class="btn btn-accent"><i class="bi bi-star me-1"></i>Write feedback</a>
                                @endif
                            @endif
                            @unless ($registration->hasAttended())
                                <form method="POST" action="{{ route('registrations.cancel', $registration) }}" data-confirm="Cancel your registration for {{ $event->event_name }}? Your seat will go to the next student on the waitlist.">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-outline-danger w-100"><i class="bi bi-x-circle me-1"></i>Cancel registration</button>
                                </form>
                            @endunless
                        </div>
                    @else
                        <div class="reg-box reg-waitlisted">
                            <i class="bi bi-hourglass-split"></i>
                            <div><strong>You're on the waitlist</strong><div class="small">Position #{{ $registration->waitlist_position }}. We'll confirm you automatically if a seat opens.</div></div>
                        </div>
                        <form method="POST" action="{{ route('registrations.cancel', $registration) }}" class="mt-3" data-confirm="Leave the waitlist for {{ $event->event_name }}?">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline-danger w-100"><i class="bi bi-box-arrow-left me-1"></i>Leave waitlist</button>
                        </form>
                    @endif
                @elseif ($closedReason)
                    <div class="reg-box reg-closed"><i class="bi bi-lock"></i><div>{{ $closedReason }}</div></div>
                @else
                    <form method="POST" action="{{ route('events.register', $event) }}">
                        @csrf
                        @if ($event->is_full)
                            <p class="small text-muted">All seats are taken. Join the waitlist and you'll be confirmed automatically if someone cancels.</p>
                            <button class="btn btn-accent w-100"><i class="bi bi-hourglass-split me-1"></i>Join waitlist</button>
                        @else
                            <button class="btn btn-accent w-100"><i class="bi bi-ticket-perforated me-1"></i>Register for this event</button>
                        @endif
                    </form>
                    @if ($registration?->isCancelled())
                        <p class="small text-muted mt-2 mb-0">You cancelled earlier; registering again is fine.</p>
                    @endif
                @endif
            @elseif ($user?->isStaff() && $closedReason === null)
                <p class="small text-muted mb-0">Registration is open to students.</p>
            @endif
            @endif
        </div>
        @endif

        {{-- ----- Staff tools ----- --}}
        @can('manageAttendance', $event)
            <div class="panel panel-body mb-3">
                <h2 class="h5 mb-3">Manage event</h2>
                <div class="row text-center g-2 mb-3">
                    <div class="col-4"><div class="mini-num">{{ $event->confirmed_count }}</div><div class="small text-muted">Confirmed</div></div>
                    <div class="col-4"><div class="mini-num">{{ $event->attended_count }}</div><div class="small text-muted">Checked in</div></div>
                    <div class="col-4"><div class="mini-num">{{ $event->waitlisted_count }}</div><div class="small text-muted">Waitlist</div></div>
                </div>
                <div class="d-grid gap-2">
                    <a href="{{ route('events.attendees', $event) }}" class="btn btn-primary"><i class="bi bi-people me-1"></i>Attendees &amp; waitlist</a>
                    @if ($event->isApproved())
                        <a href="{{ route('attendance.index', ['event' => $event->id]) }}" class="btn btn-outline-primary"><i class="bi bi-qr-code-scan me-1"></i>Scan QR codes</a>
                    @endif
                    @can('issueForEvent', $event)
                        <a href="{{ route('events.certificates', $event) }}" class="btn btn-outline-primary"><i class="bi bi-award me-1"></i>Certificates</a>
                        <a href="{{ route('organizer.feedback.index', ['event_id' => $event->id]) }}" class="btn btn-outline-secondary"><i class="bi bi-star-half me-1"></i>View feedback</a>
                    @endcan
                </div>
            </div>
        @endcan

        {{-- ----- Owner approval ----- --}}
        @can('review', $event)
            <div class="panel panel-body">
                <h2 class="h5 mb-3">Approval</h2>
                <div class="d-grid gap-2">
                    @unless ($event->isApproved())
                        <form method="POST" action="{{ route('events.approve', $event) }}">@csrf
                            <button class="btn btn-success w-100"><i class="bi bi-check-lg me-1"></i>Approve &amp; publish</button></form>
                    @endunless
                    @if ($event->approval_status->value !== 'rejected')
                        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal"
                                data-name="{{ $event->event_name }}" data-action="{{ route('events.reject', $event) }}">
                            <i class="bi bi-x-lg me-1"></i>{{ $event->isApproved() ? 'Unpublish (reject)' : 'Reject' }}</button>
                    @endif
                </div>
            </div>
            @include('events._reject-modal')
        @endcan
    </div>
</div>

{{-- Poster Lightbox Modal --}}
@if ($event->hasPoster())
<div class="modal fade" id="posterModal" tabindex="-1" aria-label="Full size event poster" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bg-dark border-0">
            <div class="modal-header border-0 py-2">
                <span class="modal-title text-white small fw-semibold">{{ $event->event_name }}</span>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-2 text-center">
                <img src="{{ $event->poster_url }}" alt="Full poster for {{ $event->event_name }}" class="img-fluid rounded" style="max-height:85vh;object-fit:contain;">
            </div>
        </div>
    </div>
</div>
@endif
@endsection
