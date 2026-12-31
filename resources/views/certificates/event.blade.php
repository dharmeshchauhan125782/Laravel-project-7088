@extends('layouts.app')

@section('title', 'Event Certificates')

@section('content')
<div class="page-head">
    <div>
        <h1>Event Certificates</h1>
        <p><a href="{{ route('events.show', $event) }}" class="text-decoration-none">{{ $event->event_name }}</a> · {{ $event->event_date_label }}</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('certificates.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>All Certificates</a>
        <a href="{{ route('events.attendees', $event) }}" class="btn btn-outline-primary"><i class="bi bi-people me-1"></i>Attendance Roster</a>
        @if ($pendingIssueCount > 0)
            <form method="POST" action="{{ route('events.certificates.bulk', $event) }}"
                  data-confirm="Issue certificates to all {{ $pendingIssueCount }} eligible attended participants?">
                @csrf
                <button class="btn btn-accent"><i class="bi bi-award me-1"></i>Bulk Issue ({{ $pendingIssueCount }})</button>
            </form>
        @endif
    </div>
</div>

@include('partials.stats', ['cols' => 'col-6 col-lg-3', 'cards' => [
    ['Participants', $registrations->count(), 'people', 'primary', null],
    ['Eligible (attended)', $eligibleCount, 'person-check', 'success', null],
    ['Certificates issued', $issuedCount, 'award', 'accent', null],
    ['Pending issuance', $pendingIssueCount, 'hourglass-split', 'warning', null],
]])

<div class="panel">
    <div class="panel-head">
        <h2>Participants &amp; Certificate Status</h2>
        <span class="small text-muted">Only confirmed participants with recorded attendance are eligible.</span>
    </div>
    @if ($registrations->isEmpty())
        <div class="empty"><i class="bi bi-people"></i><p class="mt-2 mb-0">No participants registered for this event yet.</p></div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Student</th><th>Registration</th><th>Attendance</th><th>Certificate</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                @foreach ($registrations as $reg)
                    @php
                        $eligible = $reg->isEligibleForCertificate() && $event->isApproved();
                        $cert = $reg->certificate;
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $reg->user->name }}</div>
                            <div class="small text-muted">{{ $reg->user->email }}</div>
                        </td>
                        <td><span class="status-badge {{ $reg->status->badgeClass() }}">{{ $reg->status->label() }}</span></td>
                        <td>
                            @if ($reg->hasAttended())
                                <span class="status-badge reg-attended"><i class="bi bi-check2"></i> Attended</span>
                                <div class="small text-muted">{{ $reg->attended_at->format('d M, h:i A') }}</div>
                            @else
                                <span class="status-badge reg-missed">Not attended</span>
                            @endif
                        </td>
                        <td>
                            @if ($cert)
                                <div><span class="cert-id-chip">{{ $cert->certificate_number }}</span></div>
                                <span class="status-badge {{ $cert->status_badge_class }} mt-1">{{ $cert->status_label }}</span>
                                @if ($cert->reissue_count > 0)
                                    <span class="small text-muted ms-1">(reissued ×{{ $cert->reissue_count }})</span>
                                @endif
                            @elseif ($eligible)
                                <span class="status-badge approval-pending">Eligible — ready to issue</span>
                            @else
                                <span class="small text-muted">Not eligible</span>
                            @endif
                        </td>
                        <td class="table-actions text-end">
                            @if ($cert)
                                <a href="{{ route('certificates.show', $cert) }}" class="btn btn-sm btn-outline-primary" title="View details"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('certificates.download', $cert) }}" class="btn btn-sm btn-outline-secondary" title="Download PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                                @can('reissue', $cert)
                                    <form method="POST" action="{{ route('certificates.reissue', $cert) }}" class="d-inline" data-confirm="Reissue this certificate with current details?">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-warning" title="Reissue"><i class="bi bi-arrow-repeat"></i></button>
                                    </form>
                                @endcan
                            @elseif ($eligible)
                                <a href="{{ route('events.certificates.preview', [$event, $reg]) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye me-1"></i>Preview</a>
                                <form method="POST" action="{{ route('events.certificates.issue', [$event, $reg]) }}" class="d-inline">
                                    @csrf
                                    <button class="btn btn-sm btn-primary"><i class="bi bi-award me-1"></i>Issue</button>
                                </form>
                            @else
                                <span class="small text-muted">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
