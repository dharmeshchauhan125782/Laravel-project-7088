@extends('layouts.app')

@section('title', 'Certificates')

@section('content')
<div class="page-head">
    <div>
        <h1>Digital Certificates</h1>
        <p>Issue participation certificates to students who attended your approved events.</p>
    </div>
    <a href="{{ route('portal.certificates.verify') }}" class="btn btn-outline-primary"><i class="bi bi-patch-check me-1"></i>Verify Certificate</a>
</div>

<div class="panel mb-4">
    <div class="panel-head"><h2>Your approved events</h2><span class="small text-muted">{{ $events->count() }} events</span></div>
    @if ($events->isEmpty())
        <div class="empty"><i class="bi bi-award"></i><p class="mt-2 mb-0">No approved events yet. Once an event is approved and attendance is recorded, you can issue certificates here.</p></div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Event</th><th>Date</th><th>Status</th><th>Confirmed</th><th>Eligible (Attended)</th><th>Issued</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                @foreach ($events as $event)
                    <tr>
                        <td class="fw-semibold"><a href="{{ route('events.show', $event) }}" class="text-decoration-none">{{ $event->event_name }}</a></td>
                        <td class="text-nowrap">{{ $event->event_date_label }}</td>
                        <td><span class="status-badge {{ $event->status_class }}">{{ $event->status }}</span></td>
                        <td>{{ $event->confirmed_count }}</td>
                        <td class="fw-semibold text-success">{{ $event->attended_count }}</td>
                        <td class="fw-semibold text-primary">{{ $event->issued_count }}</td>
                        <td class="text-end">
                            <a href="{{ route('events.certificates', $event) }}" class="btn btn-sm btn-primary">
                                <i class="bi bi-award me-1"></i>Manage Certificates
                            </a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="panel">
    <div class="panel-head"><h2>Issuance history</h2><span class="small text-muted">{{ $history->total() }} issued</span></div>
    @if ($history->isEmpty())
        <div class="empty"><i class="bi bi-clock-history"></i><p class="mt-2 mb-0">No certificates issued yet.</p></div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Certificate ID</th><th>Student</th><th>Event</th><th>Issued on</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                @foreach ($history as $cert)
                    <tr>
                        <td><span class="cert-id-chip">{{ $cert->certificate_number }}</span></td>
                        <td><div class="fw-semibold">{{ $cert->student_name }}</div><div class="small text-muted">{{ $cert->user?->email }}</div></td>
                        <td>{{ $cert->event_name }}</td>
                        <td class="text-nowrap">{{ $cert->issued_date_label }}</td>
                        <td><span class="status-badge {{ $cert->status_badge_class }}">{{ $cert->status_label }}</span></td>
                        <td class="table-actions text-end">
                            <a href="{{ route('certificates.show', $cert) }}" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('certificates.download', $cert) }}" class="btn btn-sm btn-outline-secondary" title="Download PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($history->hasPages())
            <div class="panel-body d-flex justify-content-center">{{ $history->links('pagination::bootstrap-5') }}</div>
        @endif
    @endif
</div>
@endsection
