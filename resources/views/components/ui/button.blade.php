@props([
    'variant' => 'saudi',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
    'full' => false,
])

@php
    $base = 'ds-focus inline-flex items-center justify-center gap-1.5 font-medium rounded-control transition-all duration-150 cursor-pointer select-none disabled:opacity-50 disabled:pointer-events-none active:scale-[0.98]';

    $variants = [
        'saudi'    => 'bg-brand-saudi text-white border border-brand-saudi hover:bg-brand-saudi-hover',
        'cobalt'   => 'bg-brand-saudi text-white border border-brand-saudi hover:bg-brand-saudi-hover',
        'deep'     => 'bg-brand-saudi-deep text-white border border-brand-saudi-deep hover:bg-brand-saudi-deep-hover',
        'coral'    => 'bg-brand-saudi-deep text-white border border-brand-saudi-deep hover:bg-brand-saudi-deep-hover',
        'white'    => 'bg-canvas text-brand-saudi border border-white/80 hover:bg-brand-saudi-soft',
        'lime'     => 'bg-canvas text-brand-saudi border border-white/80 hover:bg-brand-saudi-soft',
        'mint'     => 'bg-brand-saudi-soft text-brand-saudi border border-brand-saudi-border hover:bg-brand-saudi/15',
        'obsidian' => 'bg-brand-obsidian text-white border border-brand-obsidian hover:bg-brand-obsidian-hover',
        'outline'  => 'bg-canvas text-ink border border-line-strong hover:bg-surface hover:border-brand-saudi',
        'neutral'  => 'bg-surface text-ink border border-line hover:bg-surface-hover',
        'ghost'    => 'bg-transparent text-ink-secondary border border-transparent hover:bg-surface hover:text-ink',
    ];

    $sizes = [
        'sm' => 'h-8 px-3 text-xs',
        'md' => 'h-9 px-4 text-sm',
        'lg' => 'h-10 px-5 text-sm',
    ];

    $classes = implode(' ', [
        $base,
        $variants[$variant] ?? $variants['saudi'],
        $sizes[$size] ?? $sizes['md'],
        $full ? 'w-full' : '',
    ]);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
