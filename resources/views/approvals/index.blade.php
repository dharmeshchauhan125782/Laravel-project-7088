@extends('layouts.app')

@section('title', 'Event Approvals')

@section('content')
<div class="page-head">
    <div>
        <h1>Event approvals</h1>
        <p>Review events submitted by organizers before students can see them.</p>
    </div>
</div>

<ul class="nav nav-pills approval-tabs mb-3">
    @foreach (\App\Enums\ApprovalStatus::cases() as $tab)
        <li class="nav-item">
            <a class="nav-link {{ $filter === $tab ? 'active' : '' }}" href="{{ route('approvals.index', ['status' => $tab->value]) }}">
                {{ $tab->label() }} <span class="badge rounded-pill ms-1 tab-count">{{ $counts[$tab->value] ?? 0 }}</span>
            </a>
        </li>
    @endforeach
</ul>

<div class="panel">
    @if ($events->isEmpty())
        <div class="empty"><i class="bi bi-patch-check"></i>
            <p class="mt-2 mb-0">{{ $filter === \App\Enums\ApprovalStatus::Pending ? 'All caught up — nothing is waiting for review.' : 'No ' . strtolower($filter->label()) . ' events.' }}</p></div>
    @else
        @foreach ($events as $event)
            <div class="approval-item">
                <div class="flex-grow-1">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <a href="{{ route('events.show', $event) }}" class="fw-semibold fs-5 text-decoration-none">{{ $event->event_name }}</a>
                        <span class="status-badge {{ $event->approval_class }}">{{ $event->approval_status->label() }}</span>
                    </div>
                    <div class="small text-muted mt-1">
                        <span class="me-3"><i class="bi bi-person me-1"></i>{{ $event->organizer?->name ?? $event->organizer_name }}</span>
                        <span class="me-3"><i class="bi bi-tag me-1"></i>{{ $event->category }}</span>
                        <span class="me-3"><i class="bi bi-calendar-event me-1"></i>{{ $event->event_date_label }}, {{ $event->start_time_label }}–{{ $event->end_time_label }}</span>
                        <span class="me-3"><i class="bi bi-geo-alt me-1"></i>{{ $event->venue }}</span>
                        <span><i class="bi bi-people me-1"></i>{{ $event->capacity }} seats</span>
                    </div>
                    @if ($event->description)<p class="mb-0 mt-2 text-body-secondary">{{ Str::limit($event->description, 220) }}</p>@endif
                    @if ($event->rejection_reason)
                        <div class="small mt-2 text-danger"><i class="bi bi-chat-left-text me-1"></i>Reason: {{ $event->rejection_reason }}</div>
                    @endif
                    @if ($filter !== \App\Enums\ApprovalStatus::Pending && $event->reviewer)
                        <div class="small text-muted mt-1">Reviewed by {{ $event->reviewer->name }} on {{ $event->reviewed_at?->format('d M Y') }}</div>
                    @endif
                </div>
                <div class="d-flex flex-wrap gap-2 align-self-start">
                    <a href="{{ route('events.show', $event) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye me-1"></i>Details</a>
                    @if ($event->approval_status !== \App\Enums\ApprovalStatus::Approved)
                        <form method="POST" action="{{ route('events.approve', $event) }}">@csrf
                            <button class="btn btn-sm btn-success"><i class="bi bi-check-lg me-1"></i>Approve</button></form>
                    @endif
                    @if ($event->approval_status !== \App\Enums\ApprovalStatus::Rejected)
                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal"
                                data-name="{{ $event->event_name }}" data-action="{{ route('events.reject', $event) }}">
                            <i class="bi bi-x-lg me-1"></i>Reject</button>
                    @endif
                </div>
            </div>
        @endforeach

        @if ($events->hasPages())
            <div class="panel-body d-flex justify-content-center">{{ $events->links('pagination::bootstrap-5') }}</div>
        @endif
    @endif
</div>

@include('events._reject-modal')
@endsection
