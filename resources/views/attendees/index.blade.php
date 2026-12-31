@extends('layouts.app')

@section('title', 'Attendees')

@section('content')
<div class="page-head">
    <div>
        <h1>Attendees</h1>
        <p><a href="{{ route('events.show', $event) }}" class="text-decoration-none">{{ $event->event_name }}</a> · {{ $event->event_date_label }}</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('events.show', $event) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Event</a>
        <a href="{{ route('events.attendees.export', $event) }}" class="btn btn-outline-primary"><i class="bi bi-filetype-csv me-1"></i>Export CSV</a>
        @can('issueForEvent', $event)
            <a href="{{ route('events.certificates', $event) }}" class="btn btn-outline-primary"><i class="bi bi-award me-1"></i>Certificates</a>
        @endcan
        @if ($event->isApproved())
            <a href="{{ route('attendance.index', ['event' => $event->id]) }}" class="btn btn-accent"><i class="bi bi-qr-code-scan me-1"></i>Scan QR</a>
        @endif
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="stat tone-primary"><div class="stat-icon"><i class="bi bi-ticket-perforated-fill"></i></div><div class="stat-body"><div class="num">{{ $confirmed->count() }}<span class="of">/{{ $event->capacity }}</span></div><div class="label">Seats filled</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="stat tone-success"><div class="stat-icon"><i class="bi bi-person-check-fill"></i></div><div class="stat-body"><div class="num">{{ $attendedCount }}</div><div class="label">Checked in</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="stat tone-warning"><div class="stat-icon"><i class="bi bi-hourglass-split"></i></div><div class="stat-body"><div class="num">{{ $waitlist->count() }}</div><div class="label">On waitlist</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="stat tone-danger"><div class="stat-icon"><i class="bi bi-x-circle-fill"></i></div><div class="stat-body"><div class="num">{{ $cancelledCount }}</div><div class="label">Cancelled</div></div></div></div>
</div>

<div class="panel mb-4">
    <div class="panel-head"><h2>Confirmed attendees</h2></div>
    @if ($confirmed->isEmpty())
        <div class="empty"><i class="bi bi-people"></i><p class="mt-2 mb-0">Nobody has registered yet.</p></div>
    @else
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Student</th><th>Registered</th><th>Attendance</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @foreach ($confirmed as $reg)
                <tr>
                    <td><div class="fw-semibold">{{ $reg->user->name }}</div><div class="small text-muted">{{ $reg->user->email }}</div></td>
                    <td class="text-nowrap">{{ $reg->created_at->format('d M, h:i A') }}
                        @if ($reg->promoted_at) <div class="small text-muted">from waitlist</div> @endif</td>
                    <td>
                        @if ($reg->hasAttended())
                            <span class="status-badge reg-attended"><i class="bi bi-check2"></i> {{ $reg->attended_at->format('h:i A') }}</span>
                            @if ($reg->checkedInBy) <div class="small text-muted">by {{ $reg->checkedInBy->name }}</div> @endif
                        @else
                            <span class="status-badge reg-missed">Not yet</span>
                        @endif
                    </td>
                    <td class="table-actions text-end">
                        <form method="POST" action="{{ route('events.attendees.attendance', [$event, $reg]) }}" class="d-inline">
                            @csrf @method('PATCH')
                            <input type="hidden" name="attended" value="{{ $reg->hasAttended() ? 0 : 1 }}">
                            <button class="btn btn-sm {{ $reg->hasAttended() ? 'btn-outline-secondary' : 'btn-outline-success' }}"
                                    title="{{ $reg->hasAttended() ? 'Undo check-in' : 'Mark as attended' }}">
                                <i class="bi {{ $reg->hasAttended() ? 'bi-arrow-counterclockwise' : 'bi-check-lg' }}"></i>
                                <span class="visually-hidden">{{ $reg->hasAttended() ? 'Undo check-in' : 'Mark attended' }}</span></button>
                        </form>
                        @unless ($reg->hasAttended())
                            <form method="POST" action="{{ route('registrations.cancel', $reg) }}" class="d-inline"
                                  data-confirm="Remove {{ $reg->user->name }} from this event? The next waitlisted student will get the seat.">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" title="Remove registration"><i class="bi bi-person-x"></i><span class="visually-hidden">Remove</span></button>
                            </form>
                        @endunless
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>

<div class="panel">
    <div class="panel-head"><h2>Waitlist</h2><span class="text-muted small">first come, first served</span></div>
    @if ($waitlist->isEmpty())
        <div class="empty"><i class="bi bi-hourglass"></i><p class="mt-2 mb-0">The waitlist is empty.</p></div>
    @else
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>#</th><th>Student</th><th>Joined</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @foreach ($waitlist as $i => $reg)
                <tr>
                    <td class="fw-semibold">{{ $i + 1 }}</td>
                    <td><div class="fw-semibold">{{ $reg->user->name }}</div><div class="small text-muted">{{ $reg->user->email }}</div></td>
                    <td class="text-nowrap">{{ $reg->waitlisted_at?->format('d M, h:i A') }}</td>
                    <td class="table-actions text-end">
                        <form method="POST" action="{{ route('registrations.cancel', $reg) }}" class="d-inline" data-confirm="Remove {{ $reg->user->name }} from the waitlist?">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" title="Remove from waitlist"><i class="bi bi-person-x"></i><span class="visually-hidden">Remove</span></button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>
@endsection
