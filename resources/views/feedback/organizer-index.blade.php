@extends('layouts.app')

@section('title', 'Feedback & Reviews')

@section('content')
<div class="page-head">
    <div>
        <h1>Feedback &amp; Reviews</h1>
        <p>Student ratings, distribution, and suggestions for your events (read-only).</p>
    </div>
</div>

<form method="GET" class="panel panel-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-4">
            <label for="event_id" class="form-label mb-1">Filter by event</label>
            <select id="event_id" name="event_id" class="form-select">
                <option value="">All my events</option>
                @foreach ($myEvents as $ev)
                    <option value="{{ $ev->id }}" @selected((int) request('event_id') === $ev->id)>{{ $ev->event_name }} ({{ $ev->event_date_label }})</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label for="rating" class="form-label mb-1">Star rating</label>
            <select id="rating" name="rating" class="form-select">
                <option value="">All ratings</option>
                @for ($s = 5; $s >= 1; $s--)
                    <option value="{{ $s }}" @selected((int) request('rating') === $s)>{{ $s }} Star{{ $s > 1 ? 's' : '' }}</option>
                @endfor
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="sentiment" class="form-label mb-1">Sentiment</label>
            <select id="sentiment" name="sentiment" class="form-select">
                <option value="">All</option>
                <option value="positive" @selected(request('sentiment') === 'positive')>Positive (4–5★)</option>
                <option value="neutral" @selected(request('sentiment') === 'neutral')>Neutral (3★)</option>
                <option value="negative" @selected(request('sentiment') === 'negative')>Negative (1–2★)</option>
            </select>
        </div>
        <div class="col-12 col-md-3 d-flex gap-2">
            <button class="btn btn-primary flex-fill">Apply</button>
            <a href="{{ route('organizer.feedback.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

@include('partials.stats', ['cols' => 'col-6 col-lg-3', 'cards' => [
    ['Average rating', $stats['total'] ? number_format($stats['avg_overall'], 1) . '/5' : '—', 'star-fill', 'warning', null],
    ['Total reviews', $stats['total'], 'chat-square-quote', 'primary', null],
    ['Positive (4–5★)', $stats['positive'], 'emoji-smile', 'success', route('organizer.feedback.index', ['sentiment' => 'positive'])],
    ['Negative (1–2★)', $stats['negative'], 'emoji-frown', 'danger', route('organizer.feedback.index', ['sentiment' => 'negative'])],
]])

<div class="row g-3 mb-4">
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
            <div class="row g-2 text-center border-top mt-3 pt-3 small">
                <div class="col-4"><div class="fw-bold fs-6">{{ $stats['total'] ? number_format($stats['avg_organization'], 1) : '—' }}</div><div class="text-muted">Organization</div></div>
                <div class="col-4"><div class="fw-bold fs-6">{{ $stats['total'] ? number_format($stats['avg_management'], 1) : '—' }}</div><div class="text-muted">Management</div></div>
                <div class="col-4"><div class="fw-bold fs-6">{{ $stats['total'] ? number_format($stats['avg_experience'], 1) : '—' }}</div><div class="text-muted">Experience</div></div>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="panel panel-body h-100">
            <h2 class="h5 mb-3">Rating breakdown chart</h2>
            <div class="chart-box" style="height:220px"><canvas id="orgRatingChart" aria-label="Rating distribution chart" role="img"></canvas></div>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-head"><h2>Student reviews &amp; suggestions</h2><span class="small text-muted">{{ $reviews->total() }} reviews</span></div>
    @forelse ($reviews as $item)
        <div class="review-card">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-1">
                <div>
                    <span class="fw-bold">{{ $item->user?->name ?? 'Student' }}</span>
                    <span class="text-muted small mx-1">·</span>
                    <a href="{{ route('events.show', $item->event) }}" class="small fw-semibold text-decoration-none">{{ $item->event->event_name }}</a>
                </div>
                <div class="d-flex align-items-center gap-2">
                    @include('partials.stars', ['rating' => $item->overall_rating])
                    <span class="status-badge {{ $item->sentiment_class }}">{{ $item->sentiment_label }}</span>
                </div>
            </div>
            <div class="small text-muted mb-2">
                {{ $item->created_at->format('d M Y, h:i A') }} ·
                Org {{ $item->organization_rating }}/5 · Mgmt {{ $item->management_rating }}/5 · Exp {{ $item->experience_rating }}/5
            </div>
            <p class="mb-2">{{ $item->review }}</p>
            @if ($item->suggestions)
                <div class="small text-muted rounded p-2" style="background: var(--surface-subtle)"><strong>Suggestion:</strong> {{ $item->suggestions }}</div>
            @endif
        </div>
    @empty
        <div class="empty"><i class="bi bi-chat-left-text"></i><p class="mt-2 mb-0">No reviews match your current filters.</p></div>
    @endforelse
    @if ($reviews->hasPages())
        <div class="panel-body d-flex justify-content-center">{{ $reviews->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var ctx = document.getElementById('orgRatingChart');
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
