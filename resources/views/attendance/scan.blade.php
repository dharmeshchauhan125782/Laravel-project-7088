@extends('layouts.app')

@section('title', 'QR Check-in')

@section('content')
<div class="page-head">
    <div>
        <h1>QR check-in</h1>
        <p>Scan a student's ticket to mark them as attended.</p>
    </div>
</div>

@if ($events->isEmpty())
    <div class="panel empty"><i class="bi bi-qr-code-scan"></i>
        <p class="mt-2 mb-3">You have no published events to check people in for yet.</p>
        <a href="{{ route('events.index') }}" class="btn btn-primary">View events</a></div>
@else
<div class="row g-3" id="scanner-app"
     data-scan-url="{{ route('attendance.scan') }}">
    <div class="col-lg-7">
        <div class="panel panel-body">
            <label for="scanEvent" class="form-label">Event</label>
            <select id="scanEvent" class="form-select mb-3">
                @foreach ($events as $e)
                    <option value="{{ $e->id }}"
                            data-window="from {{ $e->starts_at->copy()->subHours(config('events.checkin_opens_hours_before'))->format('d M, h:i A') }} to {{ $e->ends_at->copy()->addHours(config('events.checkin_closes_hours_after'))->format('d M, h:i A') }}"
                            data-checked="{{ $e->attended_count }}" data-total="{{ $e->confirmed_count }}"
                            data-open="{{ $e->isCheckInOpen() ? 1 : 0 }}" @selected($selected?->id === $e->id)>
                        {{ $e->event_name }} — {{ $e->event_date_label }}{{ $e->isCheckInOpen() ? '' : ' (check-in closed)' }}
                    </option>
                @endforeach
            </select>
            <p class="small text-muted" id="windowNote" style="margin-top: -.5rem"></p>

            <div id="reader" class="scanner-box"></div>

            <div class="d-flex flex-wrap gap-2 mt-3">
                <button type="button" id="startBtn" class="btn btn-primary"><i class="bi bi-camera-video me-1"></i>Start camera</button>
                <button type="button" id="stopBtn" class="btn btn-outline-secondary d-none"><i class="bi bi-stop-circle me-1"></i>Stop</button>
            </div>
            <p class="small text-muted mt-2 mb-0">Camera access needs HTTPS (or <code>localhost</code>). No camera? Paste the QR text from the student’s ticket below, or mark them on the Attendees page.</p>

            <hr>
            <form id="manualForm" class="row g-2" autocomplete="off">
                <div class="col">
                    <label for="manualToken" class="visually-hidden">QR text</label>
                    <input type="text" id="manualToken" class="form-control" placeholder="Paste QR text (CEMS:…)" maxlength="200">
                </div>
                <div class="col-auto"><button class="btn btn-accent" type="submit"><i class="bi bi-check2-circle me-1"></i>Check in</button></div>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div id="resultCard" class="scan-result scan-idle" aria-live="polite">
            <i class="bi bi-upc-scan"></i>
            <div><strong>Ready to scan</strong><div class="small">Point the camera at a ticket.</div></div>
        </div>

        <div class="panel panel-body mt-3">
            <div class="d-flex justify-content-between align-items-baseline mb-1">
                <h2 class="h6 mb-0">Checked in</h2>
                <span class="fw-semibold"><span id="checkedCount">0</span> / <span id="totalCount">0</span></span>
            </div>
            <div class="progress mb-3" style="height:8px"><div id="checkedBar" class="progress-bar bg-success" style="width:0%"></div></div>
            <h2 class="h6">Recent scans</h2>
            <ul id="recentList" class="list-unstyled mb-0 small"><li class="text-muted">Nothing scanned yet.</li></ul>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script src="{{ asset('vendor/html5-qrcode/html5-qrcode.min.js') }}"></script>
<script src="{{ asset('js/scanner.js') }}?v={{ filemtime(public_path('js/scanner.js')) }}"></script>
@endpush
