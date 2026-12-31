{{-- Primary 4 KPI Statistics Cards --}}
@include('partials.stats', ['cols' => 'col-6 col-xl-3', 'cards' => [
    ['Registered Events', $myCounts['total'], 'ticket-perforated-fill', 'primary', route('registrations.index')],
    ['Upcoming Events', $upcomingCount, 'calendar2-week-fill', 'accent', route('registrations.index')],
    ['Completed Events', $completedCount, 'check-circle-fill', 'success', route('registrations.index')],
    ['My Certificates', $certificateCount, 'award-fill', 'secondary', route('student.certificates.index')],
]])

{{-- Quick Actions --}}
<div class="row g-2 mb-4" aria-label="Quick actions">
    <div class="col-6 col-md-4 col-xl">
        <a href="{{ route('events.index') }}" class="quick-action-tile h-100">
            <i class="bi bi-compass-fill"></i><span>Browse Events</span>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <a href="{{ route('calendar.index') }}" class="quick-action-tile h-100">
            <i class="bi bi-calendar3"></i><span>Calendar</span>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <a href="{{ route('registrations.index') }}" class="quick-action-tile h-100">
            <i class="bi bi-ticket-perforated-fill"></i><span>My Registrations</span>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <a href="{{ route('student.certificates.index') }}" class="quick-action-tile h-100">
            <i class="bi bi-award-fill"></i><span>Certificates</span>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <a href="{{ route('student.feedback.index') }}" class="quick-action-tile h-100">
            <i class="bi bi-star-fill text-warning"></i><span>Feedback ({{ $feedbackCount }})</span>
        </a>
    </div>
</div>

{{-- Recommended / Upcoming Open Events as Visual Poster Cards --}}
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h2 class="h5 mb-0"><i class="bi bi-stars text-primary me-2"></i>Recommended Upcoming Events</h2>
        <div class="small text-muted">Open campus cultural events you can join right now</div>
    </div>
    <a href="{{ route('events.index') }}" class="btn btn-sm btn-outline-primary">Explore All Events <i class="bi bi-arrow-right ms-1"></i></a>
</div>

@if ($openEvents->isNotEmpty())
    <div class="row g-3 mb-4">
        @foreach ($openEvents as $event)
            <div class="col-12 col-md-6 col-xl-4">
                <article class="poster-card">
                    <a href="{{ route('events.show', $event) }}" class="poster-card-media text-decoration-none">
                        @if ($event->hasPoster())
                            <img src="{{ $event->poster_url }}" alt="Poster for {{ $event->event_name }}" loading="lazy">
                        @else
                            <div class="poster-card-placeholder">
                                <i class="bi bi-stars"></i>
                                <span class="small fw-semibold">{{ $event->category }}</span>
                            </div>
                        @endif
                        <span class="poster-overlay-badge">{{ $event->category }}</span>
                    </a>
                    <div class="poster-card-body">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <span class="status-badge {{ $event->is_full ? 'reg-waitlisted' : 'status-upcoming' }}">
                                {{ $event->is_full ? 'Waitlist Open' : $event->seats_left . ' seats left' }}
                            </span>
                            <span class="small text-muted">{{ $event->event_date_label }}</span>
                        </div>
                        <h3 class="h6 fw-bold mb-1">
                            <a href="{{ route('events.show', $event) }}" class="text-decoration-none text-body">{{ $event->event_name }}</a>
                        </h3>
                        <div class="small text-muted mb-3">
                            <div><i class="bi bi-clock me-1"></i>{{ $event->start_time_label }} &middot; {{ $event->end_time_label }}</div>
                            <div class="text-truncate"><i class="bi bi-geo-alt me-1"></i>{{ $event->venue }}</div>
                        </div>
                        <div class="mt-auto">
                            @include('partials.seat-meter', ['event' => $event, 'compact' => true])
                            <a href="{{ route('events.show', $event) }}" class="btn btn-sm btn-primary w-100 mt-3">
                                {{ $event->is_full ? 'Join Waitlist' : 'View & Register' }}
                            </a>
                        </div>
                    </div>
                </article>
            </div>
        @endforeach
    </div>
@else
    <div class="panel mb-4">
        <div class="empty py-4">
            <i class="bi bi-calendar-check"></i>
            <p class="mt-2 mb-0">No other open events right now. Check back soon or explore past highlights!</p>
        </div>
    </div>
@endif

{{-- My Tickets & My Upcoming Registrations --}}
<div class="row g-3 mb-4">
    <div class="col-lg-6" id="tickets">
        <div class="panel h-100">
            <div class="panel-head">
                <h2><i class="bi bi-qr-code text-primary me-2"></i>My Tickets</h2>
                @if ($tickets->isNotEmpty())
                    <a href="{{ route('registrations.show', $tickets->first()) }}" class="btn btn-sm btn-accent">Open Latest QR</a>
                @endif
            </div>
            @forelse ($tickets as $reg)
                <a href="{{ route('registrations.show', $reg) }}" class="list-row text-decoration-none">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        @if ($reg->event->hasPoster())
                            <img src="{{ $reg->event->poster_url }}" alt="{{ $reg->event->event_name }}" class="event-mini-poster" loading="lazy">
                        @else
                            <span class="event-mini-poster-placeholder"><i class="bi bi-qr-code"></i></span>
                        @endif
                        <div class="min-w-0">
                            <div class="fw-semibold text-body text-truncate">{{ $reg->event->event_name }}</div>
                            <div class="small text-muted text-truncate">{{ $reg->event->event_date_label }} &middot; {{ $reg->event->start_time_label }} &middot; Code {{ $reg->ticket_code }}</div>
                        </div>
                    </div>
                    <span class="btn btn-sm btn-primary text-nowrap"><i class="bi bi-qr-code me-1"></i>Ticket</span>
                </a>
            @empty
                <div class="empty py-4"><i class="bi bi-ticket-perforated"></i><p class="mt-2 mb-0">No active tickets yet. Register for an event to get your QR pass.</p></div>
            @endforelse
        </div>
    </div>

    <div class="col-lg-6">
        <div class="panel h-100">
            <div class="panel-head">
                <h2><i class="bi bi-calendar2-check text-primary me-2"></i>My Registrations</h2>
                <a href="{{ route('registrations.index') }}" class="btn btn-sm btn-outline-primary">All Registrations</a>
            </div>
            @forelse ($myRegistrations as $reg)
                <a href="{{ route('registrations.show', $reg) }}" class="list-row text-decoration-none">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        @if ($reg->event->hasPoster())
                            <img src="{{ $reg->event->poster_url }}" alt="{{ $reg->event->event_name }}" class="event-mini-poster" loading="lazy">
                        @else
                            <span class="event-mini-poster-placeholder"><i class="bi bi-calendar-event"></i></span>
                        @endif
                        <div class="min-w-0">
                            <div class="fw-semibold text-body text-truncate">{{ $reg->event->event_name }}</div>
                            <div class="small text-muted text-truncate">{{ $reg->event->event_date_label }} &middot; {{ $reg->event->venue }}</div>
                        </div>
                    </div>
                    <span class="status-badge {{ $reg->status->badgeClass() }}">
                        {{ $reg->isWaitlisted() ? 'Waitlist #' . $reg->waitlist_position : 'Confirmed' }}
                    </span>
                </a>
            @empty
                <div class="empty py-4"><i class="bi bi-calendar"></i><p class="mt-2 mb-0">You have no upcoming registrations yet.</p></div>
            @endforelse
        </div>
    </div>
</div>

{{-- My Certificates & Recent Activities --}}
<div class="row g-3">
    <div class="col-lg-6">
        <div class="panel h-100">
            <div class="panel-head">
                <h2><i class="bi bi-award-fill text-primary me-2"></i>My Certificates</h2>
                <a href="{{ route('student.certificates.index') }}" class="btn btn-sm btn-outline-primary">View All ({{ $certificateCount }})</a>
            </div>
            @forelse ($myCertificatesList as $cert)
                <div class="list-row">
                    <div class="min-w-0">
                        <div class="fw-semibold text-truncate">{{ $cert->event_name }}</div>
                        <div class="small text-muted">
                            <span class="cert-id-chip">{{ $cert->certificate_number }}</span>
                            <span class="ms-1">{{ $cert->issued_date_label }}</span>
                        </div>
                    </div>
                    <a href="{{ route('certificates.download', $cert) }}" class="btn btn-sm btn-outline-secondary flex-shrink-0">
                        <i class="bi bi-file-earmark-pdf me-1"></i>PDF
                    </a>
                </div>
            @empty
                <div class="empty py-4"><i class="bi bi-award"></i><p class="mt-2 mb-0">Certificates appear here once issued after you attend an event.</p></div>
            @endforelse
        </div>
    </div>

    <div class="col-lg-6">
        <div class="panel h-100">
            <div class="panel-head">
                <h2><i class="bi bi-clock-history text-primary me-2"></i>Recent Activities</h2>
            </div>
            @forelse ($recentRegistrations as $reg)
                <a href="{{ route('registrations.show', $reg) }}" class="list-row text-decoration-none">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        @if ($reg->event->hasPoster())
                            <img src="{{ $reg->event->poster_url }}" alt="{{ $reg->event->event_name }}" class="event-mini-poster" loading="lazy">
                        @else
                            <span class="event-mini-poster-placeholder"><i class="bi bi-clock-history"></i></span>
                        @endif
                        <div class="min-w-0">
                            <div class="fw-semibold text-body text-truncate">{{ $reg->event->event_name }}</div>
                            <div class="small text-muted">Registered {{ $reg->created_at->diffForHumans() }}</div>
                        </div>
                    </div>
                    <span class="status-badge {{ $reg->status->badgeClass() }}">{{ $reg->status->label() }}</span>
                </a>
            @empty
                <div class="empty py-4"><i class="bi bi-clock-history"></i><p class="mt-2 mb-0">No recent activity yet.</p></div>
            @endforelse
        </div>
    </div>
</div>
