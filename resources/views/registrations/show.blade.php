@extends('layouts.app')

@section('title', 'Ticket')

@php $event = $registration->event; @endphp

@section('content')
<div class="page-head d-print-none">
    <div>
        <h1>Event ticket</h1>
        <p>{{ $registration->user->name }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ auth()->user()->isStudent() ? route('registrations.index') : route('events.attendees', $event) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
        @if ($svg)
            <a href="{{ route('registrations.qr', $registration) }}" download="ticket-{{ $registration->ticket_code }}.svg" class="btn btn-outline-primary"><i class="bi bi-download me-1"></i>Download QR</a>
            <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>
        @endif
    </div>
</div>

<div class="ticket mx-auto">
    <div class="ticket-top">
        <div class="small text-uppercase opacity-75">{{ $event->category }}</div>
        <h2 class="ticket-title">{{ $event->event_name }}</h2>
        <div class="ticket-meta">
            <span><i class="bi bi-calendar-event me-1"></i>{{ $event->event_date_label }}</span>
            <span><i class="bi bi-clock me-1"></i>{{ $event->start_time_label }} – {{ $event->end_time_label }}</span>
            <span><i class="bi bi-geo-alt me-1"></i>{{ $event->venue }}</span>
        </div>
    </div>

    <div class="ticket-body text-center">
        @if ($registration->isConfirmed() && $svg)
            @if ($registration->hasAttended())
                <div class="reg-box reg-confirmed justify-content-center mb-3">
                    <i class="bi bi-check-circle-fill"></i>
                    <div><strong>Checked in</strong> at {{ $registration->attended_at->format('h:i A') }}</div>
                </div>
            @endif
            <div class="qr-frame" role="img" aria-label="QR code for ticket {{ $registration->ticket_code }}">{!! $svg !!}</div>
            <div class="ticket-code">{{ $registration->ticket_code }}</div>
            <p class="small text-muted mb-0">Show this QR code at the entrance. It is unique to you and stops working if you cancel. (Ticket ID: for reference only.)</p>
        @elseif ($registration->isWaitlisted())
            <div class="reg-box reg-waitlisted justify-content-center">
                <i class="bi bi-hourglass-split"></i>
                <div><strong>Waitlist position #{{ $registration->waitlist_position }}</strong>
                    <div class="small">Your QR code appears here automatically if a seat opens up.</div></div>
            </div>
        @else
            <div class="reg-box reg-closed justify-content-center">
                <i class="bi bi-x-circle"></i>
                <div><strong>This registration was cancelled.</strong><div class="small">The QR code is no longer valid.</div></div>
            </div>
        @endif
    </div>

    <div class="ticket-foot d-print-none">
        <span>Ticket holder: <strong>{{ $registration->user->name }}</strong></span>
        @if ($registration->isConfirmed() && ! $registration->hasAttended() && auth()->user()->isStudent())
            <form method="POST" action="{{ route('registrations.cancel', $registration) }}" class="d-inline"
                  data-confirm="Cancel your registration for {{ $event->event_name }}? Your seat will be released.">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-circle me-1"></i>Cancel</button>
            </form>
        @endif
    </div>
</div>
@endsection
