@props([
    'percentage' => 0,
    'label' => 'Infrastructure Health Index',
    'subtitle' => null,
])
@php
    $pct = max(0, min(100, (float) $percentage));
    $circumference = 2 * M_PI * 96; // r = 96
    $offset = $circumference - ($pct / 100) * $circumference;
@endphp
<div class="cf-gauge-wrap" role="img" aria-label="{{ $label }}: {{ $pct }}%">
    <svg class="cf-gauge-svg" viewBox="0 0 220 220">
        <defs>
            <linearGradient id="cfHealthGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#34D399" />
                <stop offset="50%" stop-color="#159B83" />
                <stop offset="100%" stop-color="#60A5FA" />
            </linearGradient>
        </defs>
        <circle class="cf-gauge-track" cx="110" cy="110" r="96" stroke-dasharray="10 5" />
        <circle
            class="cf-gauge-progress"
            cx="110"
            cy="110"
            r="96"
            stroke-dasharray="{{ $circumference }}"
            stroke-dashoffset="{{ $offset }}"
            data-target-offset="{{ $offset }}"
        />
    </svg>
    <div class="cf-gauge-center">
        <div class="cf-gauge-percent" data-count-to="{{ $pct }}" data-suffix="%">{{ $pct }}%</div>
        <div class="cf-gauge-caption">{{ $label }}</div>
        @if($subtitle)
            <div class="small mt-1" style="color: rgba(255,255,255,0.72); font-size:0.72rem;">{{ $subtitle }}</div>
        @endif
    </div>
</div>
