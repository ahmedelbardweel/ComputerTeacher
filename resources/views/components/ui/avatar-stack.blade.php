@props([
    'items' => [],
    'extra' => null,
    'ring' => 'ring-white',
    'size' => 'md',
])

@php
    $sizeClasses = match ($size) {
        'sm' => 'h-6 w-6 text-[10px]',
        'lg' => 'h-8 w-8 text-xs',
        default => 'h-7 w-7 text-[10px]',
    };

    $palettes = [
        'bg-emerald-100 text-emerald-950',
        'bg-teal-100 text-teal-950',
        'bg-stone-200 text-stone-900',
        'bg-lime-100 text-lime-950',
        'bg-slate-200 text-slate-900',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'flex items-center -space-x-1.5 rtl:space-x-reverse']) }}>
    @foreach ($items as $index => $item)
        @php
            $name = is_array($item) ? ($item['name'] ?? 'م') : $item;
            $src = is_array($item) ? ($item['src'] ?? null) : null;
            $initials = is_array($item) && isset($item['initials'])
                ? $item['initials']
                : collect(explode(' ', $name))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
            $tone = is_array($item) && isset($item['bg'])
                ? $item['bg']
                : $palettes[$index % count($palettes)];
        @endphp

        @if ($src)
            <img
                src="{{ $src }}"
                alt="{{ $name }}"
                title="{{ $name }}"
                class="{{ $sizeClasses }} rounded-[5px] object-cover ring-2 {{ $ring }} shrink-0"
            >
        @else
            <span
                title="{{ $name }}"
                class="{{ $sizeClasses }} {{ $tone }} inline-flex items-center justify-center rounded-[5px] font-semibold ring-2 {{ $ring }} shrink-0"
            >
                {{ $initials }}
            </span>
        @endif
    @endforeach

    @if ($extra)
        <span class="{{ $sizeClasses }} inline-flex items-center justify-center rounded-[5px] bg-canvas text-ink font-semibold ring-2 {{ $ring }} shrink-0 tabular-nums border border-line">
            {{ str_starts_with((string) $extra, '+') ? $extra : '+' . $extra }}
        </span>
    @endif
</div>
