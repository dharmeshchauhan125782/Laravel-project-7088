{{-- Needs $event with withSeatCounts()/loadCount values for accurate numbers. --}}
@php
    $meterClass = $event->is_full ? 'meter-full' : ($event->fill_percent >= 80 ? 'meter-warn' : 'meter-ok');
@endphp
<div class="seat-meter {{ $meterClass }}" @isset($compact) data-compact @endisset>
    <div class="d-flex justify-content-between align-items-baseline small mb-1">
        <span class="fw-semibold">{{ $event->seats_taken }} / {{ $event->capacity }} seats</span>
        <span class="text-muted">
            @if ($event->is_full)
                Full{{ $event->waitlist_count ? ' · ' . $event->waitlist_count . ' waiting' : '' }}
            @else
                {{ $event->seats_left }} left
            @endif
        </span>
    </div>
    <div class="progress" role="progressbar" aria-label="Seats filled" aria-valuenow="{{ $event->fill_percent }}" aria-valuemin="0" aria-valuemax="100">
        <div class="progress-bar" style="width: {{ $event->fill_percent }}%"></div>
    </div>
</div>
