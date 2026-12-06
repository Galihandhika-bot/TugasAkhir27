@props([
    'label',
    'value',
    'hint' => null,
    'delta' => null,
    'deltaLabel' => null,
    'icon' => null,
    'href' => null,
    // Angka yang harus segera ditindaklanjuti (mis. menunggu pembayaran)
    // diberi aksen amber supaya tidak sama bobotnya dengan angka informasi.
    'attention' => false,
])

@php
    $isUp = is_numeric($delta) && $delta > 0;
    $isFlat = is_numeric($delta) && (float) $delta === 0.0;
    $deltaTone = $isFlat ? 'text-text-muted' : ($isUp ? 'text-success' : 'text-error');
    $tag = $href ? 'a' : 'div';
    $shell = 'group block rounded-lg border bg-surface p-4 shadow-sm transition-colors duration-150 '
        .($attention ? 'border-warning/30 bg-warning-light/40 ' : 'border-border-subtle ')
        .($href ? 'hover:border-border-strong' : '');
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @endif
    {{ $attributes->merge(['class' => $shell]) }}
>
    <div class="flex items-start justify-between gap-3">
        <p class="text-xs font-medium uppercase tracking-wide {{ $attention ? 'text-warning' : 'text-text-muted' }}">{{ $label }}</p>
        @if ($icon)
            <span class="rounded-md bg-surface-sunken p-1.5 text-text-muted group-hover:text-text-secondary">
                <x-icon name="{{ $icon }}" class="size-4" />
            </span>
        @endif
    </div>

    <p class="tnum mt-2 text-2xl font-semibold text-text-primary">{{ $value }}</p>

    <div class="mt-1 flex items-center gap-2 text-xs">
        @if (!is_null($delta))
            <span class="tnum inline-flex items-center gap-1 font-medium {{ $deltaTone }}">
                <x-icon name="{{ $isFlat ? 'minus' : ($isUp ? 'arrow-up' : 'arrow-down') }}" class="size-3" />
                {{ rtrim(rtrim(number_format((float) $delta, 1, ',', '.'), '0'), ',') }}%
            </span>
            <span class="text-text-tertiary">{{ $deltaLabel ?? 'vs kemarin' }}</span>
        @elseif ($hint)
            <span class="text-text-muted">{{ $hint }}</span>
        @endif
    </div>
</{{ $tag }}>
