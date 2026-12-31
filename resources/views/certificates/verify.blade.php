@extends('layouts.app')

@section('title', 'Verify Certificate')

@section('content')
<div class="page-head">
    <div>
        <h1>Verify Certificate Authenticity</h1>
        <p>Enter a unique certificate number to confirm its validity.</p>
    </div>
</div>

<div class="panel panel-body mx-auto mb-4" style="max-width:680px">
    <form method="GET" action="{{ auth()->check() ? route('portal.certificates.verify') : route('certificates.verify') }}">
        <label for="number" class="form-label">Certificate ID</label>
        <div class="input-group input-group-lg">
            <input type="text" id="number" name="number" class="form-control font-monospace"
                   placeholder="e.g. CEMS-2026-E0001-AB12CD" value="{{ $queryNumber }}" required>
            <button type="submit" class="btn btn-primary"><i class="bi bi-patch-check me-1"></i>Verify</button>
        </div>
    </form>
</div>

@if ($searched)
    <div class="mx-auto" style="max-width:680px">
        @if (! $certificate)
            <div class="panel panel-body border-danger text-center py-4">
                <i class="bi bi-x-circle-fill text-danger fs-1"></i>
                <h2 class="h4 fw-bold mt-2 mb-1">Certificate Not Found</h2>
                <p class="text-muted mb-0">No certificate matches <span class="font-monospace fw-semibold">{{ $queryNumber }}</span>. Please check the number and try again.</p>
            </div>
        @elseif ($certificate->isRevoked())
            <div class="panel panel-body border-danger">
                <div class="text-center mb-3">
                    <i class="bi bi-slash-circle-fill text-danger fs-1"></i>
                    <h2 class="h4 fw-bold text-danger mt-2 mb-1">Certificate Revoked (Invalid)</h2>
                    <p class="text-muted mb-0">This certificate was officially revoked and is no longer valid.</p>
                </div>
                <dl class="row small mb-0 border-top pt-3">
                    <dt class="col-4 text-muted">Certificate ID</dt><dd class="col-8 font-monospace fw-bold">{{ $certificate->certificate_number }}</dd>
                    <dt class="col-4 text-muted">Issued To</dt><dd class="col-8">{{ $certificate->student_name }}</dd>
                    <dt class="col-4 text-muted">Event</dt><dd class="col-8">{{ $certificate->event_name }}</dd>
                    <dt class="col-4 text-muted">Revoked On</dt><dd class="col-8">{{ $certificate->revoked_at?->format('d M Y, h:i A') }}</dd>
                    @if ($certificate->revocation_reason)
                        <dt class="col-4 text-muted">Reason</dt><dd class="col-8 text-danger">{{ $certificate->revocation_reason }}</dd>
                    @endif
                </dl>
            </div>
        @else
            <div class="panel panel-body border-success">
                <div class="text-center mb-3">
                    <i class="bi bi-patch-check-fill text-success fs-1"></i>
                    <h2 class="h4 fw-bold text-success mt-2 mb-1">Authentic &amp; Valid Certificate</h2>
                    <p class="text-muted mb-0">Verified record from {{ $institutionName }}.</p>
                </div>
                <dl class="row small mb-0 border-top pt-3">
                    <dt class="col-4 text-muted">Certificate ID</dt><dd class="col-8 font-monospace fw-bold">{{ $certificate->certificate_number }}</dd>
                    <dt class="col-4 text-muted">Participant Name</dt><dd class="col-8 fw-semibold">{{ $certificate->student_name }}</dd>
                    <dt class="col-4 text-muted">Event Name</dt><dd class="col-8 fw-semibold">{{ $certificate->event_name }}</dd>
                    <dt class="col-4 text-muted">Event Date</dt><dd class="col-8">{{ $certificate->event_date_label }}</dd>
                    <dt class="col-4 text-muted">Issued Date</dt><dd class="col-8">{{ $certificate->issued_date_label }}</dd>
                    <dt class="col-4 text-muted">Organizer</dt><dd class="col-8">{{ $certificate->organizer_name }}</dd>
                </dl>
            </div>
        @endif
    </div>
@endif
@endsection
