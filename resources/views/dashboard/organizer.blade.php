@php
    $rate = $registrationTotals['confirmed'] ? round($registrationTotals['attended'] / $registrationTotals['confirmed'] * 100) : 0;
@endphp

{{-- Primary 6 KPI Statistics Cards --}}
@include('partials.stats', ['cols' => 'col-6 col-md-4 col-xl-2', 'cards' => [
    ['Total Events', $stats['total'], 'collection-fill', 'primary', route('events.index', ['mine' => 1])],
    ['Approved Events', $approvalCounts['approved'], 'patch-check-fill', 'success', route('approvals.index', ['status' => 'approved'])],
    ['Pending Events', $approvalCounts['pending'], 'hourglass-split', 'warning', route('approvals.index')],
    ['Rejected Events', $approvalCounts['rejected'], 'x-octagon-fill', 'danger', route('approvals.index', ['status' => 'rejected'])],
    ['Total Registrations', $registrationTotals['total'], 'ticket-perforated-fill', 'accent', route('analytics.index')],
    ['Total Attendance', $registrationTotals['attended'], 'person-check-fill', 'secondary', route('attendance.index')],
]])

{{-- Quick Actions Bar --}}
<div class="row g-2 mb-4" aria-label="Quick actions">
    <div class="col-6 col-md-4 col-xl-2">
        <a href="{{ route('events.create') }}" class="quick-action-tile h-100">
            <i class="bi bi-plus-circle-fill"></i><span>Create Event</span>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <a href="{{ route('approvals.index') }}" class="quick-action-tile h-100">
            <i class="bi bi-patch-check-fill"></i><span>Approvals ({{ $approvalCounts['pending'] }})</span>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <a href="{{ route('attendance.index') }}" class="quick-action-tile h-100">
            <i class="bi bi-qr-code-scan"></i><span>QR Scanner</span>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <a href="{{ route('certificates.index') }}" class="quick-action-tile h-100">
            <i class="bi bi-award-fill"></i><span>Certificates ({{ $certificateCount }})</span>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <a href="{{ route('organizer.feedback.index') }}" class="quick-action-tile h-100">
            <i class="bi bi-star-fill text-warning"></i><span>Rating {{ $feedbackCount ? $feedbackAvg . '/5' : '—' }}</span>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <a href="{{ route('analytics.index') }}" class="quick-action-tile h-100">
            <i class="bi bi-bar-chart-line-fill"></i><span>Analytics</span>
        </a>
    </div>
</div>

{{-- Event Performance & Attendance Statistics --}}
<div class="row g-3 mb-4">
    <div class="col-xl-8">
        <div class="panel h-100">
            <div class="panel-head">
                <div>
                    <h2><i class="bi bi-bar-chart-fill text-primary me-2"></i>Event Performance</h2>
                    <div class="small text-muted">Confirmed registrations vs checked-in attendance across your approved events</div>
                </div>
                <a href="{{ route('analytics.index') }}" class="btn btn-sm btn-outline-primary">Full Report</a>
            </div>
            <div class="panel-body">
                @if ($performanceChart['labels']->isNotEmpty())
                    <div class="chart-box" style="height:265px">
                        <canvas id="orgPerfChart" aria-label="Event performance chart" role="img"></canvas>
                    </div>
                @else
                    <div class="empty py-5">
                        <i class="bi bi-bar-chart"></i>
                        <p class="mt-2 mb-0">Event performance charts will appear once your events are approved.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="panel h-100">
            <div class="panel-head">
                <h2><i class="bi bi-person-check-fill text-success me-2"></i>Attendance Statistics</h2>
                <span class="module-chip">{{ $rate }}% rate</span>
            </div>
            <div class="panel-body d-flex flex-column justify-content-between">
                <div class="chart-box" style="height:190px">
                    <canvas id="orgAttendanceRing" aria-label="Attendance rate chart" role="img"></canvas>
                </div>
                <div class="row g-2 text-center mt-3 pt-3 border-top">
                    <div class="col-4">
                        <div class="fw-bold fs-5 text-primary">{{ $registrationTotals['confirmed'] }}</div>
                        <div class="small text-muted">Confirmed</div>
                    </div>
                    <div class="col-4">
                        <div class="fw-bold fs-5 text-success">{{ $registrationTotals['attended'] }}</div>
                        <div class="small text-muted">Attended</div>
                    </div>
                    <div class="col-4">
                        <div class="fw-bold fs-5 text-warning">{{ $registrationTotals['waitlisted'] }}</div>
                        <div class="small text-muted">Waitlist</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- My Events & Upcoming Events --}}
<div class="row g-3 mb-4">
    <div class="col-xl-7">
        <div class="panel h-100">
            <div class="panel-head">
                <h2><i class="bi bi-calendar-event-fill text-primary me-2"></i>My Events</h2>
                <div class="d-flex gap-2">
                    <a href="{{ route('approvals.index') }}" class="btn btn-sm btn-accent">Approvals ({{ $approvalCounts['pending'] }})</a>
                    <a href="{{ route('events.create') }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> New</a>
                </div>
            </div>
            @forelse ($recentEvents as $event)
                <div class="list-row">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        @if ($event->hasPoster())
                            <img src="{{ $event->poster_url }}" alt="{{ $event->event_name }}" class="event-mini-poster" loading="lazy">
                        @else
                            <span class="event-mini-poster-placeholder"><i class="bi bi-stars"></i></span>
                        @endif
                        <div class="min-w-0">
                            <a class="fw-semibold text-body text-decoration-none d-block text-truncate" href="{{ route('events.show', $event) }}">{{ $event->event_name }}</a>
                            <div class="small text-muted text-truncate">{{ $event->event_date_label }} &middot; {{ $event->venue }} &middot; {{ $event->confirmed_count }}/{{ $event->capacity }} seats</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <span class="status-badge {{ $event->approval_class }}">{{ $event->approval_status->label() }}</span>
                        <a href="{{ route('events.attendees', $event) }}" class="btn btn-sm btn-outline-secondary" title="Attendees"><i class="bi bi-people"></i></a>
                    </div>
                </div>
            @empty
                <div class="empty py-5">
                    <i class="bi bi-calendar-plus"></i>
                    <p class="mt-2 mb-3">You haven't created any events yet.</p>
                    <a href="{{ route('events.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Create Event</a>
                </div>
            @endforelse
        </div>
    </div>

    <div class="col-xl-5">
        <div class="panel h-100">
            <div class="panel-head">
                <h2><i class="bi bi-calendar2-week text-primary me-2"></i>Upcoming Events</h2>
                <a href="{{ route('calendar.index') }}" class="btn btn-sm btn-outline-secondary">Calendar</a>
            </div>
            <div class="panel-body">
                @forelse ($upcomingEvents as $event)
                    <div class="mb-3 pb-3 {{ ! $loop->last ? 'border-bottom' : '' }}">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <a href="{{ route('events.show', $event) }}" class="flex-shrink-0 text-decoration-none">
                                @if ($event->hasPoster())
                                    <img src="{{ $event->poster_url }}" alt="{{ $event->event_name }}" class="event-mini-poster" loading="lazy">
                                @else
                                    <span class="event-mini-poster-placeholder"><i class="bi bi-calendar-event"></i></span>
                                @endif
                            </a>
                            <div class="min-w-0 flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <a class="fw-semibold text-body text-decoration-none text-truncate" href="{{ route('events.show', $event) }}">{{ $event->event_name }}</a>
                                    <span class="status-badge {{ $event->approval_class }}">{{ $event->approval_status->label() }}</span>
                                </div>
                                <div class="small text-muted">
                                    <i class="bi bi-calendar3 me-1"></i>{{ $event->event_date_label }} &middot; {{ $event->start_time_label }}
                                </div>
                            </div>
                        </div>
                        @include('partials.seat-meter', ['event' => $event, 'compact' => true])
                    </div>
                @empty
                    <div class="empty py-4"><i class="bi bi-calendar-check"></i><p class="mt-2 mb-0">No upcoming events right now.</p></div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- Recent Registrations --}}
<div class="panel">
    <div class="panel-head">
        <h2><i class="bi bi-ticket-perforated-fill text-primary me-2"></i>Recent Registrations</h2>
        <span class="small text-muted">Latest sign-ups across your events</span>
    </div>
    @if ($recentRegistrations->isEmpty())
        <div class="empty py-4"><i class="bi bi-people"></i><p class="mt-2 mb-0">No student registrations yet.</p></div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Event</th>
                        <th>Status</th>
                        <th>Registered</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentRegistrations as $reg)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar avatar-student">{{ strtoupper(mb_substr($reg->user->name, 0, 1)) }}</span>
                                    <div>
                                        <div class="fw-semibold">{{ $reg->user->name }}</div>
                                        <div class="small text-muted">{{ $reg->user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="fw-medium">{{ $reg->event->event_name }}</td>
                            <td>
                                <span class="status-badge {{ $reg->status->badgeClass() }}">{{ $reg->status->label() }}</span>
                                @if ($reg->hasAttended())
                                    <span class="status-badge reg-attended ms-1">Checked in</span>
                                @endif
                            </td>
                            <td class="small text-muted text-nowrap">{{ $reg->created_at->diffForHumans() }}</td>
                            <td class="text-end">
                                <a href="{{ route('events.attendees', $reg->event) }}" class="btn btn-sm btn-outline-primary">Roster</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;
    var perf = @json($performanceChart);
    var confirmed = {{ (int) $registrationTotals['confirmed'] }};
    var attended = {{ (int) $registrationTotals['attended'] }};
    var charts = [];

    function drawCharts() {
        charts.forEach(function (c) { c.destroy(); });
        charts = [];
        var colors = window.CEMSTheme ? window.CEMSTheme.chartColors() : {
            text: '#64748b', grid: 'rgba(100,116,139,.14)', surface: '#fff',
            primary: '#4f46e5', accent: '#06b6d4', success: '#059669'
        };
        Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
        Chart.defaults.color = colors.text;

        var perfEl = document.getElementById('orgPerfChart');
        if (perfEl && perf.labels.length) {
            charts.push(new Chart(perfEl, {
                type: 'bar',
                data: {
                    labels: perf.labels,
                    datasets: [
                        { label: 'Registered', data: perf.registered, backgroundColor: colors.primary, borderRadius: 6 },
                        { label: 'Attended', data: perf.attended, backgroundColor: colors.accent, borderRadius: 6 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { usePointStyle: true } } },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: colors.grid } },
                        x: { grid: { display: false } }
                    }
                }
            }));
        }

        var ringEl = document.getElementById('orgAttendanceRing');
        if (ringEl) {
            var remaining = Math.max(0, confirmed - attended);
            charts.push(new Chart(ringEl, {
                type: 'doughnut',
                data: {
                    labels: ['Checked In', 'Not Checked In'],
                    datasets: [{
                        data: confirmed > 0 ? [attended, remaining] : [0, 1],
                        backgroundColor: confirmed > 0 ? [colors.success, colors.grid] : [colors.grid, colors.grid],
                        borderWidth: 2,
                        borderColor: colors.surface
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '72%',
                    plugins: { legend: { position: 'bottom', labels: { usePointStyle: true } } }
                }
            }));
        }
    }

    drawCharts();
    window.addEventListener('cems:themechange', drawCharts);
});
</script>
@endpush
