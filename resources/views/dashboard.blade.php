@extends('layouts.app')

@section('title', 'Dashboard')

@php $user = auth()->user(); @endphp

@section('content')
<div class="page-head">
    <div>
        <h1>Dashboard</h1>
        <p>
            @if ($user->isAdmin()) Overview of every cultural event on campus.
            @elseif ($user->isOrganizer()) A quick look at the events you organize.
            @else Your upcoming events and tickets.
            @endif
        </p>
    </div>
    @if ($user->isStaff())
        <a href="{{ route('events.create') }}" class="btn btn-accent"><i class="bi bi-plus-lg me-1"></i>Add event</a>
    @else
        <a href="{{ route('events.index') }}" class="btn btn-accent"><i class="bi bi-search me-1"></i>Browse events</a>
    @endif
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="stat">
            <div class="num">{{ $stats['total'] }}</div>
            <div class="label"><i class="bi bi-collection"></i>Total events</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat s-upcoming">
            <div class="num">{{ $stats['upcoming'] }}</div>
            <div class="label"><i class="bi bi-hourglass-split"></i>Upcoming</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat s-completed">
            <div class="num">{{ $stats['completed'] }}</div>
            <div class="label"><i class="bi bi-check2-circle"></i>Completed</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat s-cancelled">
            <div class="num">{{ $stats['cancelled'] }}</div>
            <div class="label"><i class="bi bi-x-circle"></i>Cancelled</div>
        </div>
    </div>
</div>

@if ($user->isStudent())
    {{-- ======================= STUDENT ======================= --}}
    <div class="row g-3 mb-4">
        <div class="col-4"><div class="stat s-mini"><div class="num">{{ $myCounts['confirmed'] }}</div><div class="label"><i class="bi bi-ticket-perforated"></i>Registered</div></div></div>
        <div class="col-4"><div class="stat s-mini s-upcoming"><div class="num">{{ $myCounts['waitlisted'] }}</div><div class="label"><i class="bi bi-hourglass"></i>Waitlisted</div></div></div>
        <div class="col-4"><div class="stat s-mini s-completed"><div class="num">{{ $myCounts['attended'] }}</div><div class="label"><i class="bi bi-person-check"></i>Attended</div></div></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="panel h-100">
                <div class="panel-head">
                    <h2>My upcoming events</h2>
                    <a href="{{ route('registrations.index') }}" class="btn btn-sm btn-outline-primary">All registrations</a>
                </div>
                @forelse ($myRegistrations as $reg)
                    <a href="{{ route('registrations.show', $reg) }}" class="list-row text-decoration-none">
                        <div>
                            <div class="fw-semibold text-body">{{ $reg->event->event_name }}</div>
                            <div class="small text-muted">{{ $reg->event->event_date_label }} · {{ $reg->event->start_time_label }} · {{ $reg->event->venue }}</div>
                        </div>
                        <span class="status-badge {{ $reg->status->badgeClass() }}">
                            {{ $reg->isWaitlisted() ? 'Waitlist #' . $reg->waitlist_position : 'Confirmed' }}
                        </span>
                    </a>
                @empty
                    <div class="empty"><i class="bi bi-ticket-perforated"></i><p class="mt-2 mb-0">You have not registered for any upcoming event yet.</p></div>
                @endforelse
            </div>
        </div>
        <div class="col-lg-6">
            <div class="panel h-100">
                <div class="panel-head"><h2>Open for registration</h2><a href="{{ route('events.index') }}" class="btn btn-sm btn-outline-primary">All events</a></div>
                @forelse ($openEvents as $event)
                    <a href="{{ route('events.show', $event) }}" class="list-row text-decoration-none">
                        <div>
                            <div class="fw-semibold text-body">{{ $event->event_name }}</div>
                            <div class="small text-muted">{{ $event->event_date_label }} · {{ $event->category }}</div>
                        </div>
                        <span class="small {{ $event->is_full ? 'text-danger' : 'text-success' }} fw-semibold text-nowrap">
                            {{ $event->is_full ? 'Waitlist only' : $event->seats_left . ' seats left' }}
                        </span>
                    </a>
                @empty
                    <div class="empty"><i class="bi bi-calendar-check"></i><p class="mt-2 mb-0">No other events are open right now. Check back soon!</p></div>
                @endforelse
            </div>
        </div>
    </div>
@else
    {{-- ======================= ADMIN / ORGANIZER ======================= --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><div class="stat s-mini"><div class="num">{{ $registrationTotals['confirmed'] }}</div><div class="label"><i class="bi bi-ticket-perforated"></i>Confirmed seats</div></div></div>
        <div class="col-6 col-lg-3"><div class="stat s-mini s-upcoming"><div class="num">{{ $registrationTotals['waitlisted'] }}</div><div class="label"><i class="bi bi-hourglass"></i>On waitlists</div></div></div>
        <div class="col-6 col-lg-3"><div class="stat s-mini s-completed"><div class="num">{{ $registrationTotals['attended'] }}</div><div class="label"><i class="bi bi-person-check"></i>Checked in</div></div></div>
        <div class="col-6 col-lg-3">
            <a href="{{ $user->isAdmin() ? route('approvals.index') : route('events.index', ['approval' => 'pending', 'mine' => 1]) }}" class="text-decoration-none">
                <div class="stat s-mini {{ $pendingCount ? 's-pending' : '' }}"><div class="num">{{ $pendingCount }}</div><div class="label"><i class="bi bi-patch-check"></i>Awaiting approval</div></div>
            </a>
        </div>
    </div>

    @if ($user->isOrganizer() && $rejectedCount)
        <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-1"></i>
            {{ $rejectedCount }} of your {{ Str::plural('event', $rejectedCount) }} {{ $rejectedCount === 1 ? 'was' : 'were' }} rejected.
            <a href="{{ route('events.index', ['approval' => 'rejected', 'mine' => 1]) }}" class="alert-link">Review the feedback</a>.
        </div>
    @endif

    @if ($user->isAdmin() && $pendingEvents->isNotEmpty())
        <div class="panel mb-4">
            <div class="panel-head">
                <h2>Waiting for your approval</h2>
                <a href="{{ route('approvals.index') }}" class="btn btn-sm btn-accent">Review all ({{ $pendingCount }})</a>
            </div>
            @foreach ($pendingEvents as $event)
                <div class="list-row">
                    <div>
                        <a class="fw-semibold text-decoration-none" href="{{ route('events.show', $event) }}">{{ $event->event_name }}</a>
                        <div class="small text-muted">by {{ $event->organizer?->name ?? $event->organizer_name }} · {{ $event->event_date_label }} · {{ $event->venue }}</div>
                    </div>
                    <div class="d-flex gap-2 flex-shrink-0">
                        <form method="POST" action="{{ route('events.approve', $event) }}">@csrf
                            <button class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i><span class="d-none d-sm-inline ms-1">Approve</span></button></form>
                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal"
                                data-name="{{ $event->event_name }}" data-action="{{ route('events.reject', $event) }}">
                            <i class="bi bi-x-lg"></i><span class="d-none d-sm-inline ms-1">Reject</span></button>
                    </div>
                </div>
            @endforeach
        </div>
        @include('events._reject-modal')
    @endif

    <div class="panel">
        <div class="panel-head">
            <h2>Recently added</h2>
            <a href="{{ route('events.index') }}" class="btn btn-sm btn-outline-primary">View all events</a>
        </div>

        @if ($recentEvents->isEmpty())
            <div class="empty">
                <i class="bi bi-calendar-plus"></i>
                <p class="mt-2 mb-3">No events yet. Add your first cultural event to get started.</p>
                <a href="{{ route('events.create') }}" class="btn btn-accent">Add event</a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr><th>Event</th><th>Category</th><th>Date</th><th>Venue</th><th>Seats</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($recentEvents as $event)
                        <tr>
                            <td>
                                <a class="fw-semibold text-decoration-none" href="{{ route('events.show', $event) }}">{{ $event->event_name }}</a>
                                @unless ($event->isApproved()) <span class="status-badge {{ $event->approval_class }} ms-1">{{ $event->approval_status->label() }}</span> @endunless
                            </td>
                            <td>{{ $event->category }}</td>
                            <td>{{ $event->event_date_label }}</td>
                            <td>{{ $event->venue }}</td>
                            <td class="text-nowrap">{{ $event->seats_taken }}/{{ $event->capacity }}@if($event->waitlist_count) <span class="text-muted small">(+{{ $event->waitlist_count }})</span>@endif</td>
                            <td><span class="status-badge {{ $event->status_class }}">{{ $event->status }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endif
@endsection
