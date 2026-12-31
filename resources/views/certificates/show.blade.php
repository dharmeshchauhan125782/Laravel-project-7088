@extends('layouts.app')

@section('title', 'Certificate Details')

@section('content')
<div class="page-head">
    <div>
        <h1>Certificate Details</h1>
        <p><span class="cert-id-chip">{{ $certificate->certificate_number }}</span> · <span class="status-badge {{ $certificate->status_badge_class }}">{{ $certificate->status_label }}</span></p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ auth()->user()->isStaff() ? route('certificates.index') : route('student.certificates.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
        <a href="{{ route('certificates.verify', ['number' => $certificate->certificate_number]) }}" class="btn btn-outline-primary"><i class="bi bi-patch-check me-1"></i>Verify Link</a>
        <a href="{{ route('certificates.download', $certificate) }}" class="btn btn-primary"><i class="bi bi-file-earmark-pdf me-1"></i>Download PDF</a>
    </div>
</div>

@if ($certificate->isRevoked())
    <div class="alert alert-danger">
        <strong><i class="bi bi-slash-circle me-1"></i>This certificate has been revoked</strong>
        on {{ $certificate->revoked_at?->format('d M Y, h:i A') }}
        @if ($certificate->revoker) by {{ $certificate->revoker->name }} @endif.
        @if ($certificate->revocation_reason)<div class="mt-1">Reason: {{ $certificate->revocation_reason }}</div>@endif
    </div>
@endif

<div class="cert-preview-shell mx-auto mb-4" style="max-width:960px">
    @if ($certificate->isRevoked())
        <div class="cert-watermark">REVOKED</div>
    @endif
    <div class="mb-2">
        <span class="d-inline-flex align-items-center justify-content-center rounded-circle text-white fw-bold"
              style="width:52px;height:52px;background:#4f46e5;border:3px solid #d4a64a;font-size:1.15rem;">CE</span>
    </div>
    <div class="cert-kicker">{{ $institutionName }}</div>
    <div class="small text-muted text-uppercase mb-3">{{ $institutionSubtitle }}</div>
    <div class="cert-title">CERTIFICATE OF PARTICIPATION</div>
    <p class="text-muted mb-2">This is to proudly certify that</p>
    <div class="cert-recipient">{{ $certificate->student_name }}</div>
    <p class="mx-auto mb-4" style="max-width:650px;font-size:1.05rem;line-height:1.65;">
        has actively participated in and successfully completed the cultural event
        <strong>&ldquo;{{ $certificate->event_name }}&rdquo;</strong>
        held on <strong>{{ $certificate->event_date->format('d F Y') }}</strong>.
    </p>
    <div class="row g-3 mt-4 pt-3 border-top text-center">
        <div class="col-md-4"><div class="fw-bold">{{ $certificate->issued_at->format('d M Y') }}</div><div class="small text-muted">Date of Issue</div></div>
        <div class="col-md-4"><div class="cert-id-chip">{{ $certificate->certificate_number }}</div><div class="small text-muted mt-1">Certificate ID</div></div>
        <div class="col-md-4"><div class="fw-bold">{{ $certificate->organizer_name }}</div><div class="small text-muted">Authorized Organizer</div></div>
    </div>
</div>

<div class="panel panel-body mx-auto" style="max-width:960px">
    <dl class="row detail-list mb-0">
        <dt class="col-sm-3">Certificate ID</dt><dd class="col-sm-9"><span class="cert-id-chip">{{ $certificate->certificate_number }}</span></dd>
        <dt class="col-sm-3">Student name</dt><dd class="col-sm-9">{{ $certificate->student_name }}</dd>
        <dt class="col-sm-3">Event name</dt><dd class="col-sm-9">{{ $certificate->event_name }}</dd>
        <dt class="col-sm-3">Event completion date</dt><dd class="col-sm-9">{{ $certificate->event_date_label }}</dd>
        <dt class="col-sm-3">Certificate issue date</dt><dd class="col-sm-9">{{ $certificate->issued_at->format('d M Y, h:i A') }}</dd>
        <dt class="col-sm-3">Organizer</dt><dd class="col-sm-9">{{ $certificate->organizer_name }}</dd>
        <dt class="col-sm-3">Verification URL</dt><dd class="col-sm-9"><a href="{{ $verifyUrl }}">{{ $verifyUrl }}</a></dd>
        @if ($certificate->reissued_at)
            <dt class="col-sm-3">Last reissued</dt><dd class="col-sm-9">{{ $certificate->reissued_at->format('d M Y, h:i A') }} ({{ $certificate->reissue_count }}×)</dd>
        @endif
    </dl>
</div>
@endsection
