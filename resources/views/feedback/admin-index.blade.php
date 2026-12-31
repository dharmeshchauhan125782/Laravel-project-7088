@extends('layouts.app')

@section('title', 'Feedback Management')

@section('content')
<div class="page-head">
    <div>
        <h1>Feedback Management</h1>
        <p>Monitor platform-wide ratings, review quality, and moderate inappropriate feedback.</p>
    </div>
</div>

@include('partials.stats', ['cols' => 'col-6 col-lg-3', 'cards' => [
    ['Platform average', $stats['total'] ? number_format($stats['avg_overall'], 1) . '/5' : '—', 'star-fill', 'warning', null],
    ['Total reviews', $stats['total'], 'chat-square-quote', 'primary', null],
    ['Positive (4–5★)', $stats['positive'], 'emoji-smile', 'success', null],
    ['Hidden / Moderated', $hiddenCount, 'eye-slash', 'danger', route('admin.feedback.index', ['visibility' => 'hidden'])],
]])

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="panel panel-body h-100">
            <h2 class="h5 mb-3">Rating distribution</h2>
            @foreach ($stats['distribution'] as $star => $row)
                <div class="rating-bar-row">
                    <span class="fw-semibold">{{ $star }} <i class="bi bi-star-fill text-warning"></i></span>
                    <div class="progress"><div class="progress-bar" style="width: {{ $row['percent'] }}%"></div></div>
                    <span class="text-muted text-end">{{ $row['count'] }} ({{ $row['percent'] }}%)</span>
                </div>
            @endforeach
        </div>
    </div>
    <div class="col-lg-6">
        <div class="panel panel-body h-100">
            <h2 class="h5 mb-3">Distribution chart</h2>
            <div class="chart-box" style="height:200px"><canvas id="adminRatingChart" aria-label="Platform rating chart" role="img"></canvas></div>
        </div>
    </div>
</div>

<form method="GET" class="panel panel-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-4">
            <label for="search" class="form-label mb-1">Search</label>
            <input type="search" id="search" name="search" class="form-control" placeholder="Event, student, or review text" value="{{ request('search') }}">
        </div>
        <div class="col-6 col-md-2">
            <label for="event_id" class="form-label mb-1">Event</label>
            <select id="event_id" name="event_id" class="form-select">
                <option value="">All events</option>
                @foreach ($events as $ev)
                    <option value="{{ $ev->id }}" @selected((int) request('event_id') === $ev->id)>{{ $ev->event_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="rating" class="form-label mb-1">Rating</label>
            <select id="rating" name="rating" class="form-select">
                <option value="">All</option>
                @for ($s = 5; $s >= 1; $s--)
                    <option value="{{ $s }}" @selected((int) request('rating') === $s)>{{ $s }} Star{{ $s > 1 ? 's' : '' }}</option>
                @endfor
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="visibility" class="form-label mb-1">Visibility</label>
            <select id="visibility" name="visibility" class="form-select">
                <option value="">All</option>
                <option value="visible" @selected(request('visibility') === 'visible')>Visible</option>
                <option value="hidden" @selected(request('visibility') === 'hidden')>Hidden</option>
            </select>
        </div>
        <div class="col-6 col-md-2 d-flex gap-2">
            <button class="btn btn-primary flex-fill">Filter</button>
            <a href="{{ route('admin.feedback.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

<div class="panel">
    <div class="panel-head"><h2>All platform reviews</h2><span class="small text-muted">{{ $reviews->total() }} reviews</span></div>
    @forelse ($reviews as $item)
        <div class="review-card" @if ($item->is_hidden) style="background: var(--surface-subtle)" @endif>
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-1">
                <div>
                    <span class="fw-bold">{{ $item->user?->name ?? 'Student' }}</span>
                    <span class="small text-muted">({{ $item->user?->email }})</span>
                    <span class="text-muted mx-1">·</span>
                    <a href="{{ route('events.show', $item->event) }}" class="small fw-semibold text-decoration-none">{{ $item->event->event_name }}</a>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    @include('partials.stars', ['rating' => $item->overall_rating])
                    <span class="status-badge {{ $item->is_hidden ? 'status-cancelled' : 'status-completed' }}">
                        {{ $item->is_hidden ? 'Hidden' : 'Visible' }}
                    </span>
                    @if ($item->is_hidden)
                        <form method="POST" action="{{ route('feedback.moderate', $item) }}" class="d-inline">
                            @csrf
                            <input type="hidden" name="action" value="restore">
                            <button class="btn btn-sm btn-outline-success"><i class="bi bi-eye me-1"></i>Restore</button>
                        </form>
                    @else
                        <button type="button" class="btn btn-sm btn-outline-danger"
                                data-bs-toggle="modal" data-bs-target="#moderateModal"
                                data-action="{{ route('feedback.moderate', $item) }}"
                                data-student="{{ $item->user?->name }}"
                                data-event="{{ $item->event->event_name }}">
                            <i class="bi bi-eye-slash me-1"></i>Hide
                        </button>
                    @endif
                </div>
            </div>
            <div class="small text-muted mb-2">
                {{ $item->created_at->format('d M Y, h:i A') }} ·
                Org {{ $item->organization_rating }}/5 · Mgmt {{ $item->management_rating }}/5 · Exp {{ $item->experience_rating }}/5
            </div>
            <p class="mb-1">{{ $item->review }}</p>
            @if ($item->suggestions)
                <div class="small text-muted"><strong>Suggestion:</strong> {{ $item->suggestions }}</div>
            @endif
            @if ($item->is_hidden && $item->moderation_reason)
                <div class="small text-danger mt-2"><i class="bi bi-shield-exclamation me-1"></i>Hidden by {{ $item->moderator?->name ?? 'Admin' }}: {{ $item->moderation_reason }}</div>
            @endif
        </div>
    @empty
        <div class="empty"><i class="bi bi-chat-square-quote"></i><p class="mt-2 mb-0">No reviews match your filters.</p></div>
    @endforelse
    @if ($reviews->hasPages())
        <div class="panel-body d-flex justify-content-center">{{ $reviews->links('pagination::bootstrap-5') }}</div>
    @endif
</div>

{{-- Moderate Modal --}}
<div class="modal fade" id="moderateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="moderateForm" action="" class="modal-content">
            @csrf
            <input type="hidden" name="action" value="hide">
            <div class="modal-header">
                <h2 class="modal-title h5 fw-bold">Hide Review</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Hide review by <strong id="modStudent"></strong> for <strong id="modEvent"></strong> from organizer dashboards.</p>
                <label for="moderation_reason" class="form-label">Moderation reason <span class="text-danger">*</span></label>
                <textarea id="moderation_reason" name="moderation_reason" rows="3" class="form-control" required minlength="5" maxlength="500"
                          placeholder="e.g. Contains offensive language or spam"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-eye-slash me-1"></i>Hide Review</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('moderateModal')?.addEventListener('show.bs.modal', function (e) {
        var btn = e.relatedTarget;
        document.getElementById('moderateForm').setAttribute('action', btn.getAttribute('data-action'));
        document.getElementById('modStudent').textContent = btn.getAttribute('data-student');
        document.getElementById('modEvent').textContent = btn.getAttribute('data-event');
        document.getElementById('moderation_reason').value = '';
    });

    var ctx = document.getElementById('adminRatingChart');
    if (!ctx || typeof Chart === 'undefined') return;
    var dist = @json($stats['distribution']);
    var chart = null;
    function draw() {
        if (chart) chart.destroy();
        var colors = window.CEMSTheme ? window.CEMSTheme.chartColors() : { text: '#64748b', grid: 'rgba(100,116,139,.14)' };
        chart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['5 Stars', '4 Stars', '3 Stars', '2 Stars', '1 Star'],
                datasets: [{
                    label: 'Reviews',
                    data: [dist[5].count, dist[4].count, dist[3].count, dist[2].count, dist[1].count],
                    backgroundColor: ['#059669', '#34d399', '#f59e0b', '#fb923c', '#dc2626'],
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0, color: colors.text }, grid: { color: colors.grid } },
                    x: { ticks: { color: colors.text }, grid: { display: false } }
                }
            }
        });
    }
    draw();
    window.addEventListener('cems:themechange', draw);
});
</script>
@endpush
