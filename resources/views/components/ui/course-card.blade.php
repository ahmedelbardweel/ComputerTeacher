@props([
    'variant' => 'saudi',
    'category' => 'المهارات الرقمية',
    'title' => '',
    'completed' => 0,
    'total' => 24,
    'progressLabel' => 'التقدّم',
    'unitLabel' => 'درس',
    'bookmarked' => true,
    'avatars' => [],
    'extraCount' => null,
    'ctaLabel' => 'متابعة',
    'ctaHref' => '#',
])

@php
    $styles = [
        'saudi' => [
            'surface' => 'bg-brand-saudi text-white border border-brand-saudi-deep/30',
            'badge'   => 'translucent',
            'ring'    => 'ring-brand-saudi',
            'cta'     => 'white',
        ],
        'deep' => [
            'surface' => 'bg-brand-saudi-deep text-white border border-brand-obsidian/30',
            'badge'   => 'translucent',
            'ring'    => 'ring-brand-saudi-deep',
            'cta'     => 'white',
        ],
        'obsidian' => [
            'surface' => 'bg-brand-obsidian text-white border border-line/20',
            'badge'   => 'translucent',
            'ring'    => 'ring-brand-obsidian',
            'cta'     => 'saudi',
        ],
    ];

    $theme = $styles[$variant] ?? $styles['saudi'];
@endphp

<article {{ $attributes->merge(['class' => "flex flex-col justify-between rounded-card p-4 min-h-40 transition-all duration-150 hover:-translate-y-0.5 {$theme['surface']}"]) }}>
    {{-- Top row: Category badge & Bookmark --}}
    <div>
        <div class="flex items-start justify-between gap-2">
            <x-ui.badge :variant="$theme['badge']">{{ $category }}</x-ui.badge>

            <button
                type="button"
                data-bookmark-toggle
                aria-label="حفظ الدورة"
                aria-pressed="{{ $bookmarked ? 'true' : 'false' }}"
                class="ds-focus -m-1 rounded-[5px] p-1 text-white/85 transition hover:text-white cursor-pointer"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="{{ $bookmarked ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z" />
                </svg>
            </button>
        </div>

        <h3 class="ds-card-title mt-2.5 text-white">
            {{ $title }}
        </h3>
    </div>

    {{-- Progress bar --}}
    <div class="mt-3.5">
        <x-ui.progress-bar
            :value="$completed"
            :max="$total"
            :label="$progressLabel"
            :meta="$completed . '/' . $total . ' ' . $unitLabel"
            tone="on-color"
        />
    </div>

    {{-- Footer: Avatars + CTA --}}
    <div class="mt-3.5 flex items-center justify-between gap-2">
        <x-ui.avatar-stack :items="$avatars" :extra="$extraCount" :ring="$theme['ring']" />

        <x-ui.button :variant="$theme['cta']" size="sm" :href="$ctaHref" class="shrink-0">
            {{ $ctaLabel }}
        </x-ui.button>
    </div>
</article>
