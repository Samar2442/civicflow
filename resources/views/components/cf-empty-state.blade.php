@props([
    'icon' => 'bi-inbox',
    'title' => 'No records available yet',
    'message' => 'Data will appear here automatically once records are created.',
])
<div class="text-center py-4 px-3">
    <div class="cf-icon-box mx-auto mb-2" style="background: var(--cf-light-gray); color: var(--cf-text-secondary);">
        <i class="bi {{ $icon }}"></i>
    </div>
    <div class="fw-semibold small cf-text-primary">{{ $title }}</div>
    <div class="small cf-text-slate mt-1">{{ $message }}</div>
</div>
