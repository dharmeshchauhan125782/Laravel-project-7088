@extends('layouts.app')

@section('title', 'Feedback & Reviews')

@section('content')
<div class="page-head">
    <div>
        <h1>Feedback &amp; Reviews</h1>
        <p>Share your experience for completed events you attended and view your past reviews.</p>
    </div>
</div>

{{-- Events awaiting feedback --}}
<div class="panel mb-4">
    <div class="panel-head">
        <h2>Events awaiting your feedback</h2>
        <span class="small text-muted">{{ $pendingEvents->count() }} {{ Str::plural('event', $pendingEvents->count()) }}</span>
    </div>
    @forelse ($pendingEvents as $reg)
        <div class="list-row">
            <div>
                <a href="{{ route('events.show', $reg->event) }}" class="fw-semibold text-decoration-none">{{ $reg->event->event_name }}</a>
                <div class="small text-muted">
                    <i class="bi bi-calendar-event me-1"></i>{{ $reg->event->event_date_label }} ·
                    <i class="bi bi-geo-alt ms-1 me-1"></i>{{ $reg->event->venue }} ·
                    <span class="text-success fw-semibold"><i class="bi bi-check2-circle me-1"></i>Attended</span>
                </div>
            </div>
            <a href="{{ route('feedback.create', $reg->event) }}" class="btn btn-sm btn-accent text-nowrap">
                <i class="bi bi-star me-1"></i>Write Review
            </a>
        </div>
    @empty
        <div class="empty">
            <i class="bi bi-chat-heart"></i>
            <p class="mt-2 mb-0">No attended completed events are waiting for feedback right now.</p>
        </div>
    @endforelse
</div>

{{-- Submitted reviews --}}
<div class="panel">
    <div class="panel-head">
        <h2>My submitted reviews</h2>
        <span class="small text-muted">{{ $myFeedback->count() }} {{ Str::plural('review', $myFeedback->count()) }}</span>
    </div>
    @forelse ($myFeedback as $item)
        <div class="review-card">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                <div>
                    <a href="{{ route('events.show', $item->event) }}" class="fw-bold text-decoration-none fs-6">{{ $item->event->event_name }}</a>
                    <div class="small text-muted">{{ $item->event->event_date_label }} · Submitted {{ $item->created_at->format('d M Y') }}</div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    @include('partials.stars', ['rating' => $item->overall_rating])
                    <span class="fw-bold">{{ $item->overall_rating }}/5</span>
                    @if ($item->is_hidden)
                        <span class="status-badge status-cancelled">Moderated</span>
                    @endif
                </div>
            </div>
            <div class="d-flex flex-wrap gap-3 small text-muted mb-2">
                <span>Organization: <strong>{{ $item->organization_rating }}/5</strong></span>
                <span>Management: <strong>{{ $item->management_rating }}/5</strong></span>
                <span>Experience: <strong>{{ $item->experience_rating }}/5</strong></span>
            </div>
            <p class="mb-2">{{ $item->review }}</p>
            @if ($item->suggestions)
                <div class="small text-muted rounded p-2 mb-2" style="background: var(--surface-subtle)"><strong>Suggestion:</strong> {{ $item->suggestions }}</div>
            @endif
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
                @if ($item->updated_at->gt($item->created_at))
                    <span class="small text-muted">Edited {{ $item->updated_at->diffForHumans() }}</span>
                @else
                    <span class="small text-muted">
                        @if ($item->isWithinEditWindow() && ! $item->is_hidden)
                            Editable until {{ $item->edit_deadline->format('d M Y') }}
                        @endif
                    </span>
                @endif
                @can('update', $item)
                    <a href="{{ route('feedback.edit', $item) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit Review</a>
                @endcan
            </div>
        </div>
    @empty
        <div class="empty">
            <i class="bi bi-star"></i>
            <p class="mt-2 mb-0">You haven't submitted any reviews yet.</p>
        </div>
    @endforelse
</div>
@endsection
