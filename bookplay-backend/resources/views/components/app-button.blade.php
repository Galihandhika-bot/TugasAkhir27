@props([
    'type' => 'button',
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'loading' => false,
    'disabled' => false,
])

@php
    // Satu sumber kebenaran untuk tombol admin: radius 6dp, tanpa colored shadow,
    // dan state lengkap (hover, focus ring, disabled, loading).
    $base = 'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-sm font-semibold transition-colors duration-150 '
        .'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 '
        .'disabled:pointer-events-none disabled:opacity-50 aria-disabled:pointer-events-none aria-disabled:opacity-50';

    $variants = [
        'primary' => 'bg-primary text-primary-foreground hover:bg-primary/90 active:bg-primary',
        'brand' => 'bg-brand text-white hover:bg-coral-dark active:bg-coral-dark',
        'secondary' => 'border border-border-strong bg-surface text-text-primary hover:bg-surface-sunken active:bg-surface-variant',
        'ghost' => 'text-text-secondary hover:bg-surface-sunken hover:text-text-primary',
        'danger' => 'bg-error text-white hover:bg-error/90 active:bg-error',
        'success' => 'bg-success text-white hover:bg-success/90 active:bg-success',
        'warning' => 'bg-warning text-white hover:bg-warning/90 active:bg-warning',
        'info' => 'bg-info text-white hover:bg-info/90 active:bg-info',
    ];

    $sizes = [
        'sm' => 'h-8 px-3 text-xs',
        'md' => 'h-9 px-3.5 text-[13px]',
        'lg' => 'h-11 px-4 text-sm',
    ];

    $classes = trim($base.' '.($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']));
    $isLink = filled($href);
    $isDisabled = $disabled || $loading;
@endphp

<{{ $isLink ? 'a' : 'button' }}
    @if ($isLink) href="{{ $isDisabled ? '#' : $href }}" @else type="{{ $type }}" @endif
    {{ $attributes->merge(['class' => $classes]) }}
    @if (!$isLink && $isDisabled) disabled @endif
    @if ($loading) data-loading="true" aria-busy="true" @endif
>
    <span data-btn-spinner class="{{ $loading ? 'inline-flex' : 'hidden' }}" aria-hidden="true">
        <svg class="size-3.5 animate-spin" viewBox="0 0 24 24" fill="none">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4z"></path>
        </svg>
    </span>
    <span data-btn-label class="inline-flex items-center gap-2">{{ $slot }}</span>
</{{ $isLink ? 'a' : 'button' }}>
