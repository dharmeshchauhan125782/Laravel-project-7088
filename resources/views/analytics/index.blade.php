@extends('layouts.app')

@section('title', 'Analytics')

@section('content')
<div class="page-head">
    <div>
        <h1>Analytics</h1>
        <p>{{ auth()->user()->isAdmin() ? 'Registrations and attendance across all events.' : 'Registrations and attendance for your events.' }}
           <span class="small" id="updatedAt"></span></p>
    </div>
    <div class="d-flex flex-wrap gap-2" id="analyticsFilters">
        <select id="fDays" class="form-select" aria-label="Time period">
            <option value="7">Last 7 days</option>
            <option value="30" selected>Last 30 days</option>
            <option value="90">Last 90 days</option>
            <option value="365">Last 12 months</option>
            <option value="0">All time</option>
        </select>
        <select id="fCategory" class="form-select" aria-label="Category">
            <option value="">All categories</option>
            @foreach ($categories as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach
        </select>
    </div>
</div>

<div id="analyticsError" class="alert alert-danger d-none" role="alert"></div>

<div class="row g-3 mb-3" id="kpiRow">
    @foreach ([
        ['events', 'Events', 'collection', ''],
        ['registrations', 'Confirmed registrations', 'ticket-perforated', 's-upcoming'],
        ['attended', 'Checked in', 'person-check', 's-completed'],
        ['attendance_rate', 'Attendance rate', 'percent', 's-completed'],
        ['waitlisted', 'On waitlists', 'hourglass-split', 's-upcoming'],
        ['cancelled', 'Cancellations', 'x-circle', 's-cancelled'],
    ] as [$key, $label, $icon, $cls])
        <div class="col-6 col-md-4 col-xl-2">
            <div class="stat s-mini {{ $cls }}">
                <div class="num" data-kpi="{{ $key }}">–</div>
                <div class="label"><i class="bi bi-{{ $icon }}"></i>{{ $label }}</div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-12">
        <div class="panel panel-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
                <h2 class="h5 mb-0">Registrations &amp; check-ins over time</h2>
                <span class="small text-muted">Click a legend item to hide a line</span>
            </div>
            <div class="chart-box chart-tall"><canvas id="chartTimeline" aria-label="Registrations over time" role="img"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="panel panel-body h-100">
            <h2 class="h5 mb-2">Most popular events</h2>
            <p class="small text-muted mb-2">Confirmed seats vs capacity · click a bar to open the event</p>
            <div class="chart-box"><canvas id="chartPopular" aria-label="Popular events" role="img"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="panel panel-body h-100">
            <h2 class="h5 mb-2">Registered vs attended</h2>
            <p class="small text-muted mb-2">Most recent events with registrations · click a bar to open the event</p>
            <div class="chart-box"><canvas id="chartAttendance" aria-label="Attendance by event" role="img"></canvas></div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="panel panel-body h-100">
            <h2 class="h5 mb-2">Registrations by category</h2>
            <div class="chart-box"><canvas id="chartCategory" aria-label="Registrations by category" role="img"></canvas></div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="panel panel-body h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
                <h2 class="h5 mb-0">Category performance</h2>
                <div class="btn-group btn-group-sm" role="group" aria-label="Metric">
                    <input type="radio" class="btn-check" name="catMetric" id="metricCounts" value="counts" checked>
                    <label class="btn btn-outline-primary" for="metricCounts">Counts</label>
                    <input type="radio" class="btn-check" name="catMetric" id="metricRate" value="rate">
                    <label class="btn btn-outline-primary" for="metricRate">Attendance %</label>
                </div>
            </div>
            <div class="chart-box"><canvas id="chartCategoryBar" aria-label="Category performance" role="img"></canvas></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    window.ANALYTICS = {
        dataUrl: @json(route('analytics.data')),
        eventUrl: @json(route('events.index')),
    };
</script>
<script src="{{ asset('js/analytics.js') }}"></script>
@endpush
