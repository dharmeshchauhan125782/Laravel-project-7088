@extends('layouts.app')

@section('title', 'My Certificates')

@section('content')
<div class="page-head">
    <div>
        <h1>My Certificates</h1>
        <p>Download and verify your earned participation certificates.</p>
    </div>
    <a href="{{ route('portal.certificates.verify') }}" class="btn btn-outline-primary"><i class="bi bi-patch-check me-1"></i>Verify Certificate</a>
</div>

@if ($certificates->isEmpty())
    <div class="panel">
        <div class="empty">
            <i class="bi bi-award"></i>
            <p class="mt-2 mb-3">You don't have any issued certificates yet. Attend an approved cultural event and the organizer will issue your participation certificate.</p>
            <a href="{{ route('events.index') }}" class="btn btn-primary">Browse Events</a>
        </div>
    </div>
@else
    <div class="row g-3">
        @foreach ($certificates as $cert)
            <div class="col-12 col-md-6 col-xl-4">
                <div class="panel panel-body h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <span class="cert-id-chip">{{ $cert->certificate_number }}</span>
                        <span class="status-badge {{ $cert->status_badge_class }}">{{ $cert->status_label }}</span>
                    </div>
                    <h2 class="h5 fw-bold mt-2 mb-1">{{ $cert->event_name }}</h2>
                    <div class="small text-muted mb-3">
                        <div><i class="bi bi-person me-1"></i>{{ $cert->student_name }}</div>
                        <div><i class="bi bi-calendar-event me-1"></i>Completed: {{ $cert->event_date_label }}</div>
                        <div><i class="bi bi-patch-check me-1"></i>Issued: {{ $cert->issued_date_label }}</div>
                    </div>
                    <div class="mt-auto d-flex flex-wrap gap-2">
                        <a href="{{ route('certificates.show', $cert) }}" class="btn btn-sm btn-primary flex-fill"><i class="bi bi-eye me-1"></i>Details</a>
                        <a href="{{ route('certificates.download', $cert) }}" class="btn btn-sm btn-outline-secondary flex-fill"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($certificates->hasPages())
        <div class="d-flex justify-content-center mt-4">{{ $certificates->links('pagination::bootstrap-5') }}</div>
    @endif
@endif
@endsection
