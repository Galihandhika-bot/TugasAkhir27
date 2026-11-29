@props([
    'title' => null,
    'subtitle' => null,
    'padding' => true,
])

{{-- Flat card: 1px border + hairline shadow. No thick shadows, no gradients. --}}
<section {{ $attributes->merge(['class' => 'rounded-lg border border-border-subtle bg-surface shadow-sm']) }}>
    @if ($title || isset($actions))
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-border-subtle px-5 py-3.5">
            <div>
                @if ($title)
                    <h3 class="text-sm font-semibold text-text-primary">{{ $title }}</h3>
                @endif
                @if ($subtitle)
                    <p class="mt-0.5 text-xs text-text-muted">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex items-center gap-2">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    <div class="{{ $padding ? 'p-5' : '' }}">{{ $slot }}</div>
</section>
