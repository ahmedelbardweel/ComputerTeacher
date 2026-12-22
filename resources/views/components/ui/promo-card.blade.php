@props([
    'eyebrow' => 'مسار جديد يوافق اهتماماتك',
    'category' => 'الأمن السيبراني',
    'title' => '',
    'socialLabel' => 'يتعلّمون الآن',
    'avatars' => [],
    'extraCount' => null,
    'ctaLabel' => 'عرض التفاصيل',
    'ctaHref' => '#',
])

<aside {{ $attributes->merge(['class' => 'flex flex-col justify-between rounded-card border border-line bg-brand-saudi-soft p-4 text-ink']) }}>
    <div>
        <p class="text-xs font-medium text-brand-saudi">
            {{ $eyebrow }}
        </p>

        <div class="mt-2.5">
            <x-ui.badge variant="saudi">{{ $category }}</x-ui.badge>
        </div>

        <h3 class="ds-promo-title mt-2.5">
            {{ $title }}
        </h3>
    </div>

    <div class="mt-4">
        @if ($socialLabel)
            <p class="mb-2 text-xs font-medium text-ink-secondary">
                {{ $socialLabel }}
            </p>
        @endif

        <x-ui.avatar-stack :items="$avatars" :extra="$extraCount" ring="ring-brand-saudi-soft" />

        <div class="mt-4">
            <x-ui.button variant="saudi" size="md" :href="$ctaHref" :full="true">
                {{ $ctaLabel }}
            </x-ui.button>
        </div>
    </div>
</aside>
