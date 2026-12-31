@extends('layouts.app')

@section('title', 'My Registrations')

@section('content')
<div class="page-head">
    <div>
        <h1>My registrations</h1>
        <p>Your tickets, waitlist spots and past events.</p>
    </div>
    <a href="{{ route('events.index') }}" class="btn btn-accent"><i class="bi bi-search me-1"></i>Browse events</a>
</div>

<div class="panel mb-4">
    <div class="panel-head"><h2>Upcoming</h2><span class="text-muted small">{{ $upcoming->count() }}</span></div>
    @forelse ($upcoming as $reg)
        <div class="list-row">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <a href="{{ route('events.show', $reg->event) }}" class="flex-shrink-0 text-decoration-none">
                    @if ($reg->event->hasPoster())
                        <img src="{{ $reg->event->poster_url }}" alt="Poster for {{ $reg->event->event_name }}" class="event-mini-poster" loading="lazy">
                    @else
                        <span class="event-mini-poster-placeholder"><i class="bi bi-calendar-event"></i></span>
                    @endif
                </a>
                <div class="min-w-0">
                    <a href="{{ route('events.show', $reg->event) }}" class="fw-semibold text-decoration-none d-block text-truncate">{{ $reg->event->event_name }}</a>
                    <div class="small text-muted">
                        <i class="bi bi-calendar-event me-1"></i>{{ $reg->event->event_date_label }}, {{ $reg->event->start_time_label }}
                        <i class="bi bi-geo-alt ms-2 me-1"></i>{{ $reg->event->venue }}
                    </div>
                    <div class="mt-1">
                        @if ($reg->isWaitlisted())
                            <span class="status-badge reg-waitlisted">Waitlist #{{ $reg->waitlist_position }}</span>
                        @else
                            <span class="status-badge reg-confirmed">Confirmed</span>
                            @if ($reg->hasAttended()) <span class="status-badge reg-attended"><i class="bi bi-check2"></i> Checked in</span> @endif
                        @endif
                    </div>
                </div>
            </div>
            <div class="d-flex gap-2 flex-shrink-0">
                @if ($reg->isConfirmed())
                    <a href="{{ route('registrations.show', $reg) }}" class="btn btn-sm btn-primary"><i class="bi bi-qr-code me-1"></i>Ticket</a>
                @endif
                @unless ($reg->hasAttended())
                    <form method="POST" action="{{ route('registrations.cancel', $reg) }}"
                          data-confirm="{{ $reg->isWaitlisted() ? 'Leave the waitlist?' : 'Cancel this registration? Your seat will be released.' }}">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" title="{{ $reg->isWaitlisted() ? 'Leave waitlist' : 'Cancel registration' }}"><i class="bi bi-x-lg"></i><span class="visually-hidden">Cancel</span></button>
                    </form>
                @endunless
            </div>
        </div>
    @empty
        <div class="empty"><i class="bi bi-ticket-perforated"></i><p class="mt-2 mb-3">You have no upcoming registrations.</p>
            <a href="{{ route('events.index') }}" class="btn btn-primary">Find an event</a></div>
    @endforelse
</div>

@if ($past->isNotEmpty())
<div class="panel">
    <div class="panel-head"><h2>Past &amp; cancelled</h2><span class="text-muted small">{{ $past->count() }}</span></div>
    @foreach ($past as $reg)
        <div class="list-row">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <a href="{{ route('events.show', $reg->event) }}" class="flex-shrink-0 text-decoration-none">
                    @if ($reg->event->hasPoster())
                        <img src="{{ $reg->event->poster_url }}" alt="Poster for {{ $reg->event->event_name }}" class="event-mini-poster" loading="lazy">
                    @else
                        <span class="event-mini-poster-placeholder"><i class="bi bi-clock-history"></i></span>
                    @endif
                </a>
                <div class="min-w-0">
                    <a href="{{ route('events.show', $reg->event) }}" class="fw-semibold text-decoration-none d-block text-truncate">{{ $reg->event->event_name }}</a>
                    <div class="small text-muted">{{ $reg->event->event_date_label }} &middot; {{ $reg->event->venue }}</div>
                </div>
            </div>
            @if ($reg->isCancelled())
                <span class="status-badge reg-cancelled">Cancelled</span>
            @elseif ($reg->hasAttended())
                <span class="status-badge reg-attended"><i class="bi bi-check2"></i> Attended</span>
            @elseif ($reg->isWaitlisted())
                <span class="status-badge reg-cancelled">Waitlist expired</span>
            @else
                <span class="status-badge reg-missed">Did not attend</span>
            @endif
        </div>
    @endforeach
</div>
@endif
@endsection
