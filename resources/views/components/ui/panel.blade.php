@props([
    'title' => null,
    'actionLabel' => null,
    'actionHref' => '#',
])

<section {{ $attributes->merge(['class' => 'rounded-card border border-line bg-surface p-4']) }}>
    @if ($title || $actionLabel)
        <div class="mb-3 flex items-center justify-between gap-3 border-b border-line pb-2.5">
            @if ($title)
                <h2 class="ds-section-title">{{ $title }}</h2>
            @endif

            @if ($actionLabel)
                <a href="{{ $actionHref }}" class="ds-focus rounded-[5px] text-xs font-medium text-brand-saudi transition hover:text-brand-saudi-hover">
                    {{ $actionLabel }}
                </a>
            @endif
        </div>
    @endif

    {{ $slot }}
</section>
