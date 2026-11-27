@props([
    'type' => 'button',
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'loading' => false,
    'disabled' => false,
])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-lg font-medium transition-all duration-200 ease-out focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50 disabled:active:scale-100';

    $variants = [
        'primary' => 'bg-primary text-primary-foreground shadow-sm hover:bg-primary/90 hover:shadow-md focus-visible:ring-primary',
        'secondary' => 'border border-border bg-surface text-text-primary shadow-sm hover:border-border-medium hover:bg-surface-variant focus-visible:ring-border-medium',
        'danger' => 'bg-error text-white shadow-sm hover:bg-error/90 hover:shadow-md focus-visible:ring-error',
        'success' => 'bg-success text-white shadow-sm hover:bg-success/90 hover:shadow-md focus-visible:ring-success',
        'warning' => 'bg-warning text-white shadow-sm hover:bg-warning/90 hover:shadow-md focus-visible:ring-warning',
        'ghost' => 'text-text-secondary hover:bg-surface-variant hover:text-text-primary focus-visible:ring-border-medium',
    ];

    $sizes = [
        'sm' => 'px-3 py-1.5 text-xs',
        'md' => 'px-4 py-2 text-sm',
        'lg' => 'px-5 py-2.5 text-base',
    ];

    $classes = trim($base.' '.($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']));
    $isLink = filled($href);
    $isDisabled = $disabled || $loading;
@endphp

<{{ $isLink ? 'a' : 'button' }}
    @if ($isLink) href="{{ $href }}" @else type="{{ $type }}" @endif
    {{ $attributes->merge(['class' => $classes]) }}
    @if (!$isLink && $isDisabled) disabled @endif
    @if ($loading) data-loading="true" aria-busy="true" @endif
>
    <span data-btn-spinner class="{{ $loading ? 'inline-flex' : 'hidden' }}">
        <svg class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4z"></path>
        </svg>
    </span>
    <span data-btn-label class="inline-flex items-center gap-2">{{ $slot }}</span>
</{{ $isLink ? 'a' : 'button' }}>