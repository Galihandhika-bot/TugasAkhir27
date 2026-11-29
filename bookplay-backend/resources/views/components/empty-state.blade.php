@props([
    'title',
    'description' => null,
    'icon' => 'info',
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-lg border border-dashed border-border-strong bg-surface-sunken/60 px-6 py-10 text-center']) }}>
    <span class="mb-3 rounded-full bg-surface p-2.5 text-text-tertiary ring-1 ring-border-subtle">
        <x-icon name="{{ $icon }}" class="size-5" />
    </span>

    <p class="text-sm font-semibold text-text-primary">{{ $title }}</p>

    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-text-muted">{{ $description }}</p>
    @endif

    @isset($action)
        <div class="mt-4">{{ $action }}</div>
    @endisset
</div>
