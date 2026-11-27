<div {{ $attributes->merge(['class' => 'rounded-lg border-2 border-dashed border-border bg-surface-variant p-8 text-center']) }}>
    <p class="font-medium text-text-primary">{{ $title }}</p>
    @isset($description)<p class="mt-1 text-sm text-text-muted">{{ $description }}</p>@endisset
</div>