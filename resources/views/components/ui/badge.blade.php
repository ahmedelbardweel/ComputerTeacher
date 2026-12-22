@props([
    'variant' => 'saudi',
])

@php
    $variants = [
        'saudi'       => 'bg-brand-saudi text-white border-brand-saudi',
        'cobalt'      => 'bg-brand-saudi-soft text-brand-saudi border-brand-saudi-border',
        'deep'        => 'bg-brand-saudi-deep text-white border-brand-saudi-deep',
        'coral'       => 'bg-brand-saudi-deep text-white border-brand-saudi-deep',
        'mint'        => 'bg-brand-saudi-soft text-brand-saudi border-brand-saudi-border',
        'lime'        => 'bg-brand-saudi-soft text-brand-saudi border-brand-saudi-border',
        'white'       => 'bg-canvas text-brand-saudi border-white/80',
        'translucent' => 'bg-white/15 text-white border-white/20',
        'obsidian'    => 'bg-brand-obsidian text-white border-brand-obsidian',
        'neutral'     => 'bg-surface-subtle text-ink-secondary border-line',
        'success'     => 'bg-success-soft text-success border-brand-saudi-border',
        'warning'     => 'bg-warning-soft text-warning border-amber-300',
        'danger'      => 'bg-danger-soft text-danger border-red-300',
    ];

    $classes = 'inline-flex items-center gap-1 rounded-badge border px-2.5 py-0.5 text-[11px] font-medium leading-tight '
        . ($variants[$variant] ?? $variants['saudi']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</span>
