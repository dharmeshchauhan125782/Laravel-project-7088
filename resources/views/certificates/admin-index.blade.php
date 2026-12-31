@extends('layouts.app')

@section('title', 'Certificate Management')

@section('content')
<div class="page-head">
    <div>
        <h1>Certificate Management</h1>
        <p>Monitor, search, verify, and revoke issued digital certificates.</p>
    </div>
    <a href="{{ route('portal.certificates.verify') }}" class="btn btn-outline-primary"><i class="bi bi-patch-check me-1"></i>Verify Authenticity</a>
</div>

@include('partials.stats', ['cols' => 'col-6 col-lg-3', 'cards' => [
    ['Total issued', $stats['total'], 'award', 'primary', null],
    ['Valid certificates', $stats['valid'], 'patch-check', 'success', route('certificates.index', ['status' => 'valid'])],
    ['Revoked', $stats['revoked'], 'x-octagon', 'danger', route('certificates.index', ['status' => 'revoked'])],
    ['Events certified', $stats['events'], 'calendar-check', 'accent', null],
]])

<form method="GET" class="panel panel-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-4">
            <label for="search" class="form-label mb-1">Search</label>
            <input type="search" id="search" name="search" class="form-control" placeholder="Student name or certificate ID" value="{{ request('search') }}">
        </div>
        <div class="col-6 col-md-3">
            <label for="event_id" class="form-label mb-1">Event</label>
            <select id="event_id" name="event_id" class="form-select">
                <option value="">All events</option>
                @foreach ($events as $ev)
                    <option value="{{ $ev->id }}" @selected((int) request('event_id') === $ev->id)>{{ $ev->event_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="status" class="form-label mb-1">Status</label>
            <select id="status" name="status" class="form-select">
                <option value="">All</option>
                <option value="valid" @selected(request('status') === 'valid')>Valid</option>
                <option value="revoked" @selected(request('status') === 'revoked')>Revoked</option>
            </select>
        </div>
        <div class="col-12 col-md-3 d-flex gap-2">
            <button class="btn btn-primary flex-fill"><i class="bi bi-search me-1"></i>Filter</button>
            <a href="{{ route('certificates.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

<div class="panel">
    @if ($certificates->isEmpty())
        <div class="empty"><i class="bi bi-award"></i><p class="mt-2 mb-0">No certificates match your filters.</p></div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Certificate ID</th><th>Student</th><th>Event</th><th>Issued</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                @foreach ($certificates as $cert)
                    <tr>
                        <td><span class="cert-id-chip">{{ $cert->certificate_number }}</span></td>
                        <td><div class="fw-semibold">{{ $cert->student_name }}</div><div class="small text-muted">{{ $cert->user?->email }}</div></td>
                        <td>{{ $cert->event_name }}</td>
                        <td class="text-nowrap">{{ $cert->issued_date_label }}</td>
                        <td>
                            <span class="status-badge {{ $cert->status_badge_class }}">{{ $cert->status_label }}</span>
                            @if ($cert->isRevoked() && $cert->revocation_reason)
                                <div class="small text-danger mt-1" style="max-width:220px">{{ Str::limit($cert->revocation_reason, 70) }}</div>
                            @endif
                        </td>
                        <td class="table-actions text-end">
                            <a href="{{ route('certificates.show', $cert) }}" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('certificates.download', $cert) }}" class="btn btn-sm btn-outline-secondary" title="Download PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                            @if ($cert->isValid())
                                <button type="button" class="btn btn-sm btn-outline-danger" title="Revoke"
                                        data-bs-toggle="modal" data-bs-target="#revokeModal"
                                        data-cert-id="{{ $cert->certificate_number }}"
                                        data-student="{{ $cert->student_name }}"
                                        data-action="{{ route('certificates.revoke', $cert) }}">
                                    <i class="bi bi-slash-circle"></i>
                                </button>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($certificates->hasPages())
            <div class="panel-body d-flex justify-content-center">{{ $certificates->links('pagination::bootstrap-5') }}</div>
        @endif
    @endif
</div>

{{-- Revoke Modal --}}
<div class="modal fade" id="revokeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="revokeForm" action="" class="modal-content">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title h5 fw-bold">Revoke Certificate</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Revoking certificate <strong id="revokeCertNumber"></strong> for <strong id="revokeStudent"></strong> will mark it invalid on verification checks.</p>
                <label for="revocation_reason" class="form-label">Reason for revocation <span class="text-danger">*</span></label>
                <textarea id="revocation_reason" name="revocation_reason" rows="3" class="form-control" required minlength="5" maxlength="500"
                          placeholder="e.g. Issued in error or attendance record disputed"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-slash-circle me-1"></i>Revoke Certificate</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('revokeModal')?.addEventListener('show.bs.modal', function (e) {
    var btn = e.relatedTarget;
    document.getElementById('revokeCertNumber').textContent = btn.getAttribute('data-cert-id');
    document.getElementById('revokeStudent').textContent = btn.getAttribute('data-student');
    document.getElementById('revokeForm').setAttribute('action', btn.getAttribute('data-action'));
    document.getElementById('revocation_reason').value = '';
});
</script>
@endpush
