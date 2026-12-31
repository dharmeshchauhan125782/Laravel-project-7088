@php $score = (float) ($rating ?? 0); @endphp
<span class="star-display" aria-label="{{ number_format($score, 1) }} out of 5 stars" title="{{ number_format($score, 1) }}/5">
    @for ($i = 1; $i <= 5; $i++)
        <i class="bi {{ $score >= $i ? 'bi-star-fill' : ($score >= $i - 0.5 ? 'bi-star-half' : 'bi-star star-muted') }}"></i>
    @endfor
</span>
