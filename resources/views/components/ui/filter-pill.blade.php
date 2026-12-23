@props([
    'active' => false,
    'href' => null,
])

@php
    $base = 'ds-focus inline-flex items-center justify-center rounded-control border px-3 py-1 text-xs font-medium whitespace-nowrap transition-all duration-150 cursor-pointer select-none';
    $state = $active
        ? 'bg-brand-saudi border-brand-saudi text-white'
        : 'bg-canvas border-line text-ink hover:border-line-strong hover:text-brand-saudi hover:bg-brand-saudi-soft';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => "$base $state"]) }}>
        {{ $slot }}
    </a>
@else
    <button type="button" {{ $attributes->merge(['class' => "$base $state", 'aria-pressed' => $active ? 'true' : 'false']) }}>
        {{ $slot }}
    </button>
@endif
