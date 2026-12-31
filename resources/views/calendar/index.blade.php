@extends('layouts.app')

@section('title', 'Event Calendar')

@php $user = auth()->user(); @endphp

@section('content')
<div class="page-head">
    <div>
        <h1>Event Calendar</h1>
        <p>
            @if ($user->isAdmin())
                Read-only overview of all system events across organizers.
            @elseif ($user->isOrganizer())
                Your scheduled, pending, and completed events.
            @else
                Explore upcoming cultural events and track your registrations.
            @endif
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('events.index') }}" class="btn btn-outline-secondary"><i class="bi bi-grid-3x3-gap me-1"></i>Browse Events</a>
        @can('create', \App\Models\CulturalEvent::class)
            <a href="{{ route('events.create') }}" class="btn btn-accent"><i class="bi bi-plus-lg me-1"></i>Add event</a>
        @endcan
    </div>
</div>

{{-- Filters --}}
<div class="panel panel-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-3">
            <label for="calCategory" class="form-label mb-1">Category</label>
            <select id="calCategory" class="form-select">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}">{{ $category }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label for="calStatus" class="form-label mb-1">Event status</label>
            <select id="calStatus" class="form-select">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}">{{ $status }}</option>
                @endforeach
            </select>
        </div>
        @if ($user->isStaff())
            <div class="col-6 col-md-3">
                <label for="calApproval" class="form-label mb-1">Approval status</label>
                <select id="calApproval" class="form-select">
                    <option value="">All approvals</option>
                    @foreach ($approvals as $approval)
                        <option value="{{ $approval->value }}">{{ $approval->label() }}</option>
                    @endforeach
                </select>
            </div>
        @else
            <div class="col-6 col-md-3">
                <div class="form-check pb-2">
                    <input class="form-check-input" type="checkbox" id="calRegisteredOnly">
                    <label class="form-check-label fw-semibold" for="calRegisteredOnly">My registered events only</label>
                </div>
            </div>
        @endif
        <div class="col-6 col-md-3 d-flex gap-2">
            <button type="button" id="calReset" class="btn btn-outline-secondary w-100"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset filters</button>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-3 mt-3 pt-2 border-top small text-muted">
        <span><span class="legend-dot" style="background:#4f46e5"></span>Upcoming</span>
        <span><span class="legend-dot" style="background:#059669"></span>Completed</span>
        <span><span class="legend-dot" style="background:#dc2626"></span>Cancelled</span>
        @if ($user->isStaff())
            <span><span class="legend-dot" style="background:#d97706"></span>Pending approval</span>
            <span><span class="legend-dot" style="background:#e11d48"></span>Rejected</span>
        @else
            <span><span class="legend-dot" style="background:#06b6d4"></span>Registered</span>
            <span><span class="legend-dot" style="background:#d97706"></span>Waitlisted</span>
        @endif
    </div>
</div>

<div id="calendarError" class="alert alert-danger d-none" role="alert"></div>

<div class="panel panel-body calendar-shell">
    <div id="calendarEmpty" class="empty d-none py-3 mb-2 border rounded-3" style="background: var(--surface-subtle)">
        <i class="bi bi-calendar-x"></i>
        <p class="mt-2 mb-0">No events found for the selected view and filters.</p>
    </div>
    <div id="eventCalendar"></div>
</div>

{{-- Event Detail Modal --}}
<div class="modal fade" id="calendarEventModal" tabindex="-1" aria-labelledby="calModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h2 class="modal-title h5 fw-bold mb-0" id="calModalTitle">Event Details</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <img id="calModalPoster" src="" alt="" class="img-fluid rounded mb-3 d-none w-100" style="max-height:200px;object-fit:cover;">
                <div class="d-flex flex-wrap gap-2 mb-3" id="calModalBadges"></div>
                <dl class="row mb-0 small">
                    <dt class="col-4 text-muted">Category</dt><dd class="col-8" id="calModalCategory"></dd>
                    <dt class="col-4 text-muted">Date</dt><dd class="col-8" id="calModalDate"></dd>
                    <dt class="col-4 text-muted">Time</dt><dd class="col-8" id="calModalTime"></dd>
                    <dt class="col-4 text-muted">Venue</dt><dd class="col-8" id="calModalVenue"></dd>
                    <dt class="col-4 text-muted">Organizer</dt><dd class="col-8" id="calModalOrganizer"></dd>
                    <dt class="col-4 text-muted">Seats</dt><dd class="col-8" id="calModalSeats"></dd>
                </dl>
            </div>
            <div class="modal-footer">
                <a href="#" id="calModalTicketBtn" class="btn btn-outline-success d-none"><i class="bi bi-qr-code me-1"></i>Ticket</a>
                <a href="#" id="calModalAttendeesBtn" class="btn btn-outline-secondary d-none"><i class="bi bi-people me-1"></i>Attendees</a>
                <a href="#" id="calModalViewBtn" class="btn btn-primary"><i class="bi bi-box-arrow-up-right me-1"></i>Open Event Details</a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/fullcalendar/index.global.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var calendarEl = document.getElementById('eventCalendar');
    var errorEl = document.getElementById('calendarError');
    var emptyEl = document.getElementById('calendarEmpty');
    var categoryEl = document.getElementById('calCategory');
    var statusEl = document.getElementById('calStatus');
    var approvalEl = document.getElementById('calApproval');
    var regOnlyEl = document.getElementById('calRegisteredOnly');
    var resetBtn = document.getElementById('calReset');
    var modalEl = document.getElementById('calendarEventModal');
    var modal = new bootstrap.Modal(modalEl);

    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: window.innerWidth < 640 ? 'listMonth' : 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        height: 'auto',
        navLinks: true,
        dayMaxEvents: 3,
        events: function (info, successCallback, failureCallback) {
            errorEl.classList.add('d-none');
            var params = new URLSearchParams({
                start: info.startStr,
                end: info.endStr,
                category: categoryEl.value || '',
                status: statusEl.value || '',
                approval: approvalEl ? (approvalEl.value || '') : '',
                registered: regOnlyEl && regOnlyEl.checked ? '1' : '0'
            });
            fetch(@json(route('calendar.events')) + '?' + params.toString(), {
                headers: { 'Accept': 'application/json' }
            })
            .then(function (r) {
                if (!r.ok) throw new Error('Failed to load calendar events.');
                return r.json();
            })
            .then(function (data) {
                emptyEl.classList.toggle('d-none', data.length > 0);
                successCallback(data);
            })
            .catch(function (err) {
                errorEl.textContent = err.message || 'Could not load events.';
                errorEl.classList.remove('d-none');
                failureCallback(err);
            });
        },
        eventClick: function (info) {
            info.jsEvent.preventDefault();
            var p = info.event.extendedProps;

            document.getElementById('calModalTitle').textContent = p.event_name;
            document.getElementById('calModalCategory').textContent = p.category;
            document.getElementById('calModalDate').textContent = p.date_label;
            document.getElementById('calModalTime').textContent = p.time_label;
            document.getElementById('calModalVenue').textContent = p.venue;
            document.getElementById('calModalOrganizer').textContent = p.organizer_name;
            document.getElementById('calModalSeats').textContent = p.seats_taken + ' / ' + p.capacity + (p.waitlist_count > 0 ? ' (' + p.waitlist_count + ' waitlisted)' : '');

            var posterImg = document.getElementById('calModalPoster');
            if (p.poster_url) {
                posterImg.src = p.poster_url;
                posterImg.alt = p.event_name;
                posterImg.classList.remove('d-none');
            } else {
                posterImg.classList.add('d-none');
            }

            var badges = document.getElementById('calModalBadges');
            badges.innerHTML = '';
            var addBadge = function (text, cls) {
                var span = document.createElement('span');
                span.className = 'status-badge ' + cls;
                span.textContent = text;
                badges.appendChild(span);
            };
            addBadge(p.status, p.status_class);
            @if ($user->isStaff())
                addBadge(p.approval_label, p.approval_class);
            @endif
            if (p.is_registered && p.registration_label) {
                addBadge(p.registration_label, p.registration_status === 'waitlisted' ? 'reg-waitlisted' : 'reg-confirmed');
            }

            document.getElementById('calModalViewBtn').href = p.url;

            var ticketBtn = document.getElementById('calModalTicketBtn');
            if (p.ticket_url) {
                ticketBtn.href = p.ticket_url;
                ticketBtn.classList.remove('d-none');
            } else {
                ticketBtn.classList.add('d-none');
            }

            var attBtn = document.getElementById('calModalAttendeesBtn');
            if (p.attendees_url) {
                attBtn.href = p.attendees_url;
                attBtn.classList.remove('d-none');
            } else {
                attBtn.classList.add('d-none');
            }

            modal.show();
        }
    });

    calendar.render();

    [categoryEl, statusEl, approvalEl, regOnlyEl].forEach(function (el) {
        if (el) el.addEventListener('change', function () { calendar.refetchEvents(); });
    });

    resetBtn.addEventListener('click', function () {
        categoryEl.value = '';
        statusEl.value = '';
        if (approvalEl) approvalEl.value = '';
        if (regOnlyEl) regOnlyEl.checked = false;
        calendar.refetchEvents();
    });
});
</script>
@endpush
