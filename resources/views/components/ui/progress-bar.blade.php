@props([
    'value' => 0,
    'max' => 100,
    'label' => null,
    'meta' => null,
    'tone' => 'on-color',
])

@php
    $percentage = $max > 0 ? min(100, max(0, round(($value / $max) * 100))) : 0;

    $trackClass = match ($tone) {
        'on-color' => 'bg-white/25',
        default    => 'bg-surface-hover border border-line/60',
    };

    $fillClass = match ($tone) {
        'on-color' => 'bg-white',
        'deep'     => 'bg-brand-saudi-deep',
        'obsidian' => 'bg-brand-obsidian',
        'accent'   => 'bg-brand-saudi-accent',
        default    => 'bg-brand-saudi',
    };

    $textClass = $tone === 'on-color' ? 'text-white/90' : 'text-ink-muted';
@endphp

<div {{ $attributes->merge(['class' => 'w-full']) }}>
    @if ($label || $meta)
        <div class="mb-1.5 flex items-center justify-between gap-2 text-xs {{ $textClass }}">
            <span>{{ $label }}</span>
            <span class="tabular-nums">{{ $meta }}</span>
        </div>
    @endif

    <div
        class="h-1.5 w-full overflow-hidden rounded-[5px] {{ $trackClass }}"
        role="progressbar"
        aria-valuenow="{{ $value }}"
        aria-valuemin="0"
        aria-valuemax="{{ $max }}"
    >
        <div
            class="h-full rounded-[5px] transition-all duration-300 {{ $fillClass }}"
            style="width: {{ $percentage }}%"
        ></div>
    </div>
</div>
