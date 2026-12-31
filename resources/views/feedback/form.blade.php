@extends('layouts.app')

@section('title', $isEdit ? 'Edit Feedback' : 'Submit Feedback')

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $isEdit ? 'Edit Your Review' : 'Submit Event Feedback' }}</h1>
        <p>{{ $event->event_name }} · {{ $event->event_date_label }} · {{ $event->venue }}</p>
    </div>
    <a href="{{ route('student.feedback.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<form method="POST" action="{{ $isEdit ? route('feedback.update', $feedback) : route('feedback.store', $event) }}" class="panel panel-body mx-auto" style="max-width:780px">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="mb-4 pb-3 border-bottom">
        <div class="small text-muted text-uppercase fw-bold mb-1">Event</div>
        <h2 class="h4 fw-bold mb-1">{{ $event->event_name }}</h2>
        <div class="small text-muted">{{ $event->category }} · Organized by {{ $event->organizer_name }}</div>
    </div>

    @php
        $ratingFields = [
            'overall_rating' => ['Overall Rating', 'How would you rate the event overall?'],
            'organization_rating' => ['Event Organization', 'Schedule, planning, and communication'],
            'management_rating' => ['Event Management', 'Venue setup, crowd handling, and support'],
            'experience_rating' => ['Overall Experience', 'Enjoyment, quality, and cultural value'],
        ];
    @endphp

    <div class="row g-3 mb-4">
        @foreach ($ratingFields as $name => [$label, $hint])
            <div class="col-12 col-md-6">
                <div class="border rounded-3 p-3 h-100" style="background: var(--surface-subtle)">
                    <div class="fw-bold mb-1">{{ $label }} <span class="text-danger">*</span></div>
                    <div class="small text-muted mb-2">{{ $hint }}</div>
                    <div class="star-rating" role="radiogroup" aria-label="{{ $label }}">
                        @for ($star = 5; $star >= 1; $star--)
                            <input type="radio" id="{{ $name }}_{{ $star }}" name="{{ $name }}" value="{{ $star }}"
                                   @checked((int) old($name, $feedback->{$name} ?? 0) === $star) required>
                            <label for="{{ $name }}_{{ $star }}" title="{{ $star }} star{{ $star > 1 ? 's' : '' }}">
                                <i class="bi bi-star-fill"></i>
                            </label>
                        @endfor
                    </div>
                    <div class="small fw-semibold text-primary mt-1 star-label" data-for="{{ $name }}"></div>
                    @error($name) <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                </div>
            </div>
        @endforeach
    </div>

    <div class="mb-3">
        <label for="review" class="form-label">Written Feedback <span class="text-danger">*</span></label>
        <textarea id="review" name="review" rows="4" class="form-control @error('review') is-invalid @enderror"
                  placeholder="Share what you enjoyed most and how the event went..." minlength="10" maxlength="2000" required>{{ old('review', $feedback->review) }}</textarea>
        @error('review') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="mb-4">
        <label for="suggestions" class="form-label">Suggestions for Improvement <span class="text-muted fw-normal">(optional)</span></label>
        <textarea id="suggestions" name="suggestions" rows="3" class="form-control @error('suggestions') is-invalid @enderror"
                  placeholder="Any ideas to make future events even better?" maxlength="1000">{{ old('suggestions', $feedback->suggestions) }}</textarea>
        @error('suggestions') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-accent"><i class="bi bi-send me-1"></i>{{ $isEdit ? 'Save Changes' : 'Submit Feedback' }}</button>
        <a href="{{ route('student.feedback.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var labels = { 1: 'Poor', 2: 'Fair', 3: 'Good', 4: 'Very Good', 5: 'Excellent' };
    ['overall_rating', 'organization_rating', 'management_rating', 'experience_rating'].forEach(function (name) {
        var out = document.querySelector('.star-label[data-for="' + name + '"]');
        var update = function () {
            var checked = document.querySelector('input[name="' + name + '"]:checked');
            out.textContent = checked ? checked.value + '/5 — ' + labels[checked.value] : 'Select a rating';
        };
        document.querySelectorAll('input[name="' + name + '"]').forEach(function (input) {
            input.addEventListener('change', update);
        });
        update();
    });
});
</script>
@endpush
