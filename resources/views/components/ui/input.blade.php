@props([
    'label' => null,
    'hint' => null,
    'error' => null,
    'id' => null,
])

@php
    $inputId = $id ?? 'input-' . substr(md5($label . uniqid()), 0, 8);
@endphp

<div class="w-full">
    @if ($label)
        <label for="{{ $inputId }}" class="mb-1 block text-xs font-medium text-ink-secondary">
            {{ $label }}
        </label>
    @endif

    <input
        id="{{ $inputId }}"
        {{ $attributes->merge([
            'class' => 'ds-focus h-9 w-full rounded-control border bg-canvas px-3 text-sm text-ink placeholder:text-ink-muted transition '
                . ($error ? 'border-danger' : 'border-line focus:border-brand-saudi'),
        ]) }}
    >

    @if ($error)
        <p class="mt-1 text-xs text-danger">{{ $error }}</p>
    @elseif ($hint)
        <p class="mt-1 text-xs text-ink-muted">{{ $hint }}</p>
    @endif
</div>
