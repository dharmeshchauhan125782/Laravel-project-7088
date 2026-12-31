@extends('layouts.app')

@section('title', 'Preview Certificate')

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $isPreview ? 'Certificate Preview' : 'Issued Certificate Preview' }}</h1>
        <p>{{ $certificate->student_name }} · {{ $event->event_name }}</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('events.certificates', $event) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
        @if ($isPreview)
            <form method="POST" action="{{ route('events.certificates.issue', [$event, $registration]) }}">
                @csrf
                <button class="btn btn-accent"><i class="bi bi-award me-1"></i>Confirm &amp; Issue Certificate</button>
            </form>
        @else
            <a href="{{ route('certificates.download', $registration->certificate) }}" class="btn btn-primary"><i class="bi bi-file-earmark-pdf me-1"></i>Download PDF</a>
        @endif
    </div>
</div>

@if ($isPreview)
    <div class="alert alert-info">
        <i class="bi bi-info-circle me-1"></i>This is a preview before issuance. A unique permanent certificate ID will be generated when you click <strong>Confirm &amp; Issue Certificate</strong>.
    </div>
@endif

<div class="cert-preview-shell mx-auto" style="max-width:960px">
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
        <div class="col-md-4">
            <div class="fw-bold">{{ $certificate->issued_at->format('d M Y') }}</div>
            <div class="small text-muted">Date of Issue</div>
        </div>
        <div class="col-md-4">
            <div class="cert-id-chip">{{ $certificate->certificate_number }}</div>
            <div class="small text-muted mt-1">Certificate ID</div>
        </div>
        <div class="col-md-4">
            <div class="fw-bold">{{ $certificate->organizer_name }}</div>
            <div class="small text-muted">Authorized Organizer</div>
        </div>
    </div>
</div>
@endsection
