@props([
    'variant' => 'neutral',
    'dot' => true,
])

@php
    $styles = [
        'success' => 'bg-success-light text-success ring-success/20',
        'warning' => 'bg-warning-light text-warning ring-warning/20',
        'danger' => 'bg-error-light text-error ring-error/20',
        'info' => 'bg-info-light text-info ring-info/20',
        'brand' => 'bg-brand-soft text-secondary ring-secondary/20',
        'neutral' => 'bg-surface-sunken text-text-secondary ring-border-strong/40',
    ];
    $dots = [
        'success' => 'bg-success',
        'warning' => 'bg-warning',
        'danger' => 'bg-error',
        'info' => 'bg-info',
        'brand' => 'bg-secondary',
        'neutral' => 'bg-text-tertiary',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset '.($styles[$variant] ?? $styles['neutral'])]) }}>
    @if ($dot)
        <span class="size-1.5 shrink-0 rounded-full {{ $dots[$variant] ?? $dots['neutral'] }}" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
