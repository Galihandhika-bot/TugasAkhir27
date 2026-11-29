@props([
    'name',
    'label',
    'hint' => null,
    'required' => false,
])

{{-- Label + control + inline error. Errors belong under their field, not in a banner. --}}
<div {{ $attributes->only('class')->merge(['class' => '']) }}>
    <label for="{{ $name }}" class="mb-1.5 flex items-center gap-1 text-xs font-medium text-text-secondary">
        {{ $label }}
        @if ($required)
            <span class="text-error" aria-hidden="true">*</span>
            <span class="sr-only">wajib diisi</span>
        @endif
    </label>

    {{ $slot }}

    @error($name)
        <p id="{{ $name }}-error" class="mt-1.5 flex items-start gap-1 text-xs text-error">
            <x-icon name="alert" class="mt-0.5 size-3.5 shrink-0" />
            <span>{{ $message }}</span>
        </p>
    @elseif ($hint)
        <p class="mt-1.5 text-xs text-text-muted">{{ $hint }}</p>
    @enderror
</div>
