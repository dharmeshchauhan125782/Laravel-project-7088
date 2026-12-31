{{-- $cards: list of [label, value, icon, tone, url|null]. $cols: Bootstrap column classes. --}}
<div class="row g-3 mb-4">
    @foreach ($cards as [$label, $value, $icon, $tone, $url])
        <div class="{{ $cols ?? 'col-6 col-xl-3' }}">
            <{{ $url ? 'a' : 'div' }} class="stat tone-{{ $tone }}" @if ($url) href="{{ $url }}" @endif>
                <div class="stat-icon">
                    <i class="bi bi-{{ $icon }}"></i>
                </div>
                <div class="stat-body">
                    <div class="num">{{ $value }}</div>
                    <div class="label">{{ $label }}</div>
                </div>
                @if ($url)
                    <i class="bi bi-arrow-up-right stat-arrow d-none d-sm-inline"></i>
                @endif
            </{{ $url ? 'a' : 'div' }}>
        </div>
    @endforeach
</div>
