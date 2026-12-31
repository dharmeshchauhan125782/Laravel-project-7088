{{-- Primary 6 KPI Statistics Cards --}}
@include('partials.stats', ['cols' => 'col-6 col-md-4 col-xl-2', 'cards' => [
    ['Total Users', $totalUsers, 'people-fill', 'primary', route('users.index')],
    ['Total Events', $stats['total'], 'collection-fill', 'secondary', route('events.index')],
    ['Approved Events', $approvalTotals['approved'], 'patch-check-fill', 'success', route('events.index', ['approval' => 'approved'])],
    ['Pending Events', $approvalTotals['pending'], 'hourglass-split', 'warning', route('approvals.index')],
    ['Total Registrations', $registrationTotals['total'], 'ticket-perforated-fill', 'accent', route('analytics.index')],
    ['Completed Events', $stats['completed'], 'check-circle-fill', 'success', route('events.index', ['status' => 'Completed'])],
]])

{{-- Secondary Insights Strip --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <a href="{{ route('users.index', ['role' => 'organizer']) }}" class="quick-action-tile h-100">
            <i class="bi bi-person-badge-fill"></i>
            <div>
                <div class="fw-bold fs-6 lh-1">{{ $people['organizers'] }}</div>
                <div class="small text-muted">Organizers</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="{{ route('users.index', ['role' => 'student']) }}" class="quick-action-tile h-100">
            <i class="bi bi-mortarboard-fill"></i>
            <div>
                <div class="fw-bold fs-6 lh-1">{{ $people['students'] }}</div>
                <div class="small text-muted">Students</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="{{ route('certificates.index') }}" class="quick-action-tile h-100">
            <i class="bi bi-award-fill"></i>
            <div>
                <div class="fw-bold fs-6 lh-1">{{ $certificateCount }}</div>
                <div class="small text-muted">Valid Certificates</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="{{ route('admin.feedback.index') }}" class="quick-action-tile h-100">
            <i class="bi bi-star-fill text-warning"></i>
            <div>
                <div class="fw-bold fs-6 lh-1">{{ $feedbackSummary['count'] ? $feedbackSummary['avg'] . '/5' : '—' }}</div>
                <div class="small text-muted">{{ $feedbackSummary['count'] }} {{ Str::plural('Review', $feedbackSummary['count']) }}</div>
            </div>
        </a>
    </div>
</div>

{{-- Charts: Registration Analytics & Event Analytics --}}
<div class="row g-3 mb-4">
    <div class="col-xl-8">
        <div class="panel h-100">
            <div class="panel-head">
                <div>
                    <h2><i class="bi bi-graph-up-arrow text-primary me-2"></i>Registration Analytics</h2>
                    <div class="small text-muted">Daily registrations &amp; QR check-ins over the last 14 days</div>
                </div>
                <a href="{{ route('analytics.index') }}" class="btn btn-sm btn-outline-primary">Full Analytics</a>
            </div>
            <div class="panel-body">
                <div class="chart-box" style="height:265px">
                    <canvas id="adminRegTrendChart" aria-label="Registration analytics chart" role="img"></canvas>
                </div>
                <div class="d-flex flex-wrap gap-3 mt-3 pt-2 border-top small text-muted">
                    <span><strong class="text-body">{{ $registrationTotals['confirmed'] }}</strong> confirmed</span>
                    <span><strong class="text-body">{{ $registrationTotals['waitlisted'] }}</strong> waitlisted</span>
                    <span><strong class="text-body">{{ $registrationTotals['attended'] }}</strong> checked in</span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="panel h-100">
            <div class="panel-head">
                <h2><i class="bi bi-pie-chart-fill text-primary me-2"></i>Event Analytics</h2>
                <span class="module-chip">By Category</span>
            </div>
            <div class="panel-body d-flex flex-column justify-content-center">
                @if ($categories->isNotEmpty())
                    <div class="chart-box" style="height:230px">
                        <canvas id="adminCategoryChart" aria-label="Events by category chart" role="img"></canvas>
                    </div>
                    <div class="mt-3 pt-2 border-top small d-flex justify-content-between text-muted">
                        <span>Upcoming: <strong class="text-body">{{ $stats['upcoming'] }}</strong></span>
                        <span>Cancelled: <strong class="text-body">{{ $stats['cancelled'] }}</strong></span>
                        <span>No poster: <strong class="{{ $missingPosters > 0 ? 'text-danger' : 'text-body' }}">{{ $missingPosters }}</strong></span>
                    </div>
                @else
                    <div class="empty py-4"><i class="bi bi-pie-chart"></i><p class="mt-2 mb-0">No events recorded yet.</p></div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Quick Actions & Pending Approvals --}}
<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="panel h-100">
            <div class="panel-head">
                <h2><i class="bi bi-lightning-charge-fill text-primary me-2"></i>Quick Actions</h2>
            </div>
            <div class="panel-body">
                <div class="row g-2">
                    <div class="col-6">
                        <a href="{{ route('approvals.index') }}" class="quick-action-tile h-100">
                            <i class="bi bi-patch-check-fill"></i><span>Approvals ({{ $approvalTotals['pending'] }})</span>
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="{{ route('events.create') }}" class="quick-action-tile h-100">
                            <i class="bi bi-plus-circle-fill"></i><span>Add Event</span>
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="{{ route('users.index') }}" class="quick-action-tile h-100">
                            <i class="bi bi-people-fill"></i><span>Manage Users</span>
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="{{ route('attendance.index') }}" class="quick-action-tile h-100">
                            <i class="bi bi-qr-code-scan"></i><span>QR Attendance</span>
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="{{ route('certificates.index') }}" class="quick-action-tile h-100">
                            <i class="bi bi-award-fill"></i><span>Certificates</span>
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="{{ route('activity-logs.index') }}" class="quick-action-tile h-100">
                            <i class="bi bi-shield-check"></i><span>Activity Logs</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="panel h-100">
            <div class="panel-head">
                <div>
                    <h2><i class="bi bi-hourglass-split text-warning me-2"></i>Pending Approvals</h2>
                </div>
                <a href="{{ route('approvals.index') }}" class="btn btn-sm btn-outline-primary">Review All ({{ $approvalTotals['pending'] }})</a>
            </div>
            @forelse ($pendingEventsList as $event)
                <div class="list-row">
                    <a href="{{ route('events.show', $event) }}" class="d-flex align-items-center gap-3 min-w-0 text-decoration-none">
                        @if ($event->hasPoster())
                            <img src="{{ $event->poster_url }}" alt="{{ $event->event_name }}" class="event-mini-poster" loading="lazy">
                        @else
                            <span class="event-mini-poster-placeholder"><i class="bi bi-hourglass-split"></i></span>
                        @endif
                        <div class="min-w-0">
                            <div class="fw-semibold text-body text-truncate">{{ $event->event_name }}</div>
                            <div class="small text-muted text-truncate">
                                {{ $event->organizer?->name ?? $event->organizer_name }} &middot; {{ $event->event_date_label }} &middot; {{ $event->category }}
                            </div>
                        </div>
                    </a>
                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <form method="POST" action="{{ route('events.approve', $event) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-success" title="Approve &amp; publish">
                                <i class="bi bi-check-lg me-1"></i>Approve
                            </button>
                        </form>
                        <a href="{{ route('events.show', $event) }}" class="btn btn-sm btn-outline-secondary" title="View details">
                            <i class="bi bi-eye"></i>
                        </a>
                    </div>
                </div>
            @empty
                <div class="empty py-4">
                    <i class="bi bi-patch-check"></i>
                    <p class="mt-2 mb-0">No pending events awaiting review.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>

{{-- Upcoming Events & Recent Events --}}
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="panel h-100">
            <div class="panel-head">
                <h2><i class="bi bi-calendar2-week text-primary me-2"></i>Upcoming Events</h2>
                <a href="{{ route('events.index', ['status' => 'Upcoming']) }}" class="btn btn-sm btn-outline-secondary">See All</a>
            </div>
            @forelse ($upcomingEventsList as $event)
                <a href="{{ route('events.show', $event) }}" class="list-row text-decoration-none">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        @if ($event->hasPoster())
                            <img src="{{ $event->poster_url }}" alt="{{ $event->event_name }}" class="event-mini-poster" loading="lazy">
                        @else
                            <span class="event-mini-poster-placeholder"><i class="bi bi-calendar-event"></i></span>
                        @endif
                        <div class="min-w-0">
                            <div class="fw-semibold text-body text-truncate">{{ $event->event_name }}</div>
                            <div class="small text-muted text-truncate">
                                {{ $event->event_date_label }} &middot; {{ $event->venue }}
                            </div>
                        </div>
                    </div>
                    <div class="text-end flex-shrink-0">
                        <div class="small fw-bold text-body">{{ $event->seats_taken }}/{{ $event->capacity }}</div>
                        <div class="small text-muted">seats</div>
                    </div>
                </a>
            @empty
                <div class="empty py-4"><i class="bi bi-calendar-x"></i><p class="mt-2 mb-0">No upcoming events scheduled.</p></div>
            @endforelse
        </div>
    </div>

    <div class="col-lg-6">
        <div class="panel h-100">
            <div class="panel-head">
                <h2><i class="bi bi-clock-history text-primary me-2"></i>Recent Events</h2>
                <a href="{{ route('events.index') }}" class="btn btn-sm btn-outline-secondary">Manage Events</a>
            </div>
            @forelse ($recentEvents as $event)
                <a href="{{ route('events.show', $event) }}" class="list-row text-decoration-none">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        @if ($event->hasPoster())
                            <img src="{{ $event->poster_url }}" alt="{{ $event->event_name }}" class="event-mini-poster" loading="lazy">
                        @else
                            <span class="event-mini-poster-placeholder"><i class="bi bi-stars"></i></span>
                        @endif
                        <div class="min-w-0">
                            <div class="fw-semibold text-body text-truncate">{{ $event->event_name }}</div>
                            <div class="small text-muted text-truncate">
                                {{ $event->updated_at->gt($event->created_at) ? 'Updated' : 'Created' }} {{ $event->updated_at->diffForHumans() }}
                                &middot; {{ $event->organizer?->name ?? $event->organizer_name }}
                                @if (! $event->hasPoster()) &middot; <span class="text-danger">No poster</span> @endif
                            </div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                        <span class="status-badge {{ $event->status_class }}">{{ $event->status }}</span>
                    </div>
                </a>
            @empty
                <div class="empty py-4"><i class="bi bi-calendar-plus"></i><p class="mt-2 mb-0">No events yet.</p></div>
            @endforelse
        </div>
    </div>
</div>

{{-- Recent Activities & Newest Users --}}
<div class="row g-3">
    <div class="col-xl-8">
        <div class="panel h-100">
            <div class="panel-head">
                <div>
                    <h2><i class="bi bi-shield-check text-primary me-2"></i>Recent Activities</h2>
                    <div class="small text-muted">{{ $activitySummary['total'] }} total logged &middot; {{ $activitySummary['today'] }} today</div>
                </div>
                <a href="{{ route('activity-logs.index') }}" class="btn btn-sm btn-primary">View Audit Trail</a>
            </div>
            <div class="row g-0">
                <div class="col-lg-7 border-end-lg">
                    <div class="px-3 pt-3 pb-1 small fw-bold text-uppercase text-muted">Latest System Actions</div>
                    @forelse ($activitySummary['recent'] as $log)
                        <div class="list-row">
                            <div class="min-w-0">
                                <div class="small fw-semibold">
                                    {{ $log->user_name ?? 'System' }}
                                    <span class="role-pill {{ $log->role_badge_class }} ms-1">{{ ucfirst($log->user_role) }}</span>
                                </div>
                                <div class="small text-muted text-truncate">{{ $log->description }}</div>
                            </div>
                            <span class="small text-muted text-nowrap">{{ $log->created_at?->diffForHumans() }}</span>
                        </div>
                    @empty
                        <div class="empty py-4"><i class="bi bi-clock-history"></i><p class="mt-2 mb-0">No activity recorded yet.</p></div>
                    @endforelse
                </div>
                <div class="col-lg-5">
                    <div class="px-3 pt-3 pb-1 small fw-bold text-uppercase text-muted">Recent Logins</div>
                    @forelse ($activitySummary['logins'] as $login)
                        <div class="list-row">
                            <div class="min-w-0">
                                <div class="small fw-semibold text-truncate">{{ $login->user_name }}</div>
                                <div class="small text-muted text-truncate">{{ $login->description }}</div>
                            </div>
                            <span class="small text-muted text-nowrap">{{ $login->created_at?->diffForHumans() }}</span>
                        </div>
                    @empty
                        <div class="empty py-4"><i class="bi bi-box-arrow-in-right"></i><p class="mt-2 mb-0">No recent logins.</p></div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="panel h-100">
            <div class="panel-head">
                <h2><i class="bi bi-person-plus-fill text-primary me-2"></i>Newest Users</h2>
                <a href="{{ route('users.index') }}" class="btn btn-sm btn-outline-primary">Manage</a>
            </div>
            @forelse ($recentUsers as $person)
                <div class="list-row">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span class="avatar avatar-{{ $person->role->value }}">{{ strtoupper(mb_substr($person->name, 0, 1)) }}</span>
                        <div class="min-w-0">
                            <div class="fw-semibold small text-truncate">{{ $person->name }}</div>
                            <div class="small text-muted text-truncate">Joined {{ $person->created_at->diffForHumans() }}</div>
                        </div>
                    </div>
                    <span class="role-pill {{ $person->role->badgeClass() }}">{{ $person->role->label() }}</span>
                </div>
            @empty
                <div class="empty py-4"><i class="bi bi-people"></i><p class="mt-2 mb-0">No users yet.</p></div>
            @endforelse
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;
    var trend = @json($regTrend);
    var catLabels = @json($categories->keys()->values());
    var catCounts = @json($categories->values());
    var charts = [];

    function drawCharts() {
        charts.forEach(function (c) { c.destroy(); });
        charts = [];
        var colors = window.CEMSTheme ? window.CEMSTheme.chartColors() : {
            text: '#64748b', grid: 'rgba(100,116,139,.14)', surface: '#fff',
            primary: '#4f46e5', secondary: '#7c3aed', accent: '#06b6d4', success: '#059669'
        };

        Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
        Chart.defaults.color = colors.text;

        var trendEl = document.getElementById('adminRegTrendChart');
        if (trendEl) {
            charts.push(new Chart(trendEl, {
                type: 'line',
                data: {
                    labels: trend.labels,
                    datasets: [
                        {
                            label: 'Registrations',
                            data: trend.registered,
                            borderColor: colors.primary,
                            backgroundColor: 'rgba(79, 70, 229, 0.14)',
                            fill: true,
                            tension: 0.35,
                            borderWidth: 2.5,
                            pointRadius: 3
                        },
                        {
                            label: 'Check-ins',
                            data: trend.attended,
                            borderColor: colors.accent,
                            backgroundColor: 'rgba(6, 182, 212, 0.12)',
                            fill: true,
                            tension: 0.35,
                            borderWidth: 2.5,
                            pointRadius: 3
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { position: 'bottom', labels: { usePointStyle: true } } },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: colors.grid } },
                        x: { grid: { display: false } }
                    }
                }
            }));
        }

        var catEl = document.getElementById('adminCategoryChart');
        if (catEl && catLabels.length) {
            charts.push(new Chart(catEl, {
                type: 'doughnut',
                data: {
                    labels: catLabels,
                    datasets: [{
                        data: catCounts,
                        backgroundColor: ['#4f46e5', '#7c3aed', '#06b6d4', '#10b981', '#f59e0b', '#ec4899', '#3b82f6', '#64748b'],
                        borderWidth: 2,
                        borderColor: colors.surface
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 10, font: { size: 11 } } } }
                }
            }));
        }
    }

    drawCharts();
    window.addEventListener('cems:themechange', drawCharts);
});
</script>
@endpush
