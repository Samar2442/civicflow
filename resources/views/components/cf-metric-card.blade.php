@props([
    'title',
    'value',
    'subtitle' => null,
    'icon' => 'bi-activity',
    'iconBg' => 'var(--cf-emerald-soft)',
    'iconColor' => 'var(--cf-emerald)',
])
<div class="cf-metric-card h-100">
    <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="cf-metric-label">{{ $title }}</span>
        <span class="cf-icon-box" style="background: {{ $iconBg }}; color: {{ $iconColor }};">
            <i class="bi {{ $icon }}"></i>
        </span>
    </div>
    <div class="cf-metric-value">{{ $value }}</div>
    @if($subtitle)
        <div class="small cf-text-slate mt-1">{{ $subtitle }}</div>
    @endif
</div>
