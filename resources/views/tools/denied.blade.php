<x-platform :title="$name">
    <section class="rounded-card border border-line bg-canvas text-center max-w-xl mx-auto px-4 py-12">
        <span class="inline-grid place-items-center size-12 bg-brand-saudi-soft text-brand-saudi rounded-control"><x-icon name="toolbox"/></span>
        <h2 class="ds-section-title my-3">{{ $name }} غير متاحة لحسابك حاليًا</h2>
        <p class="text-sm text-ink-secondary mb-5">أعمالك المحفوظة تبقى في حسابك. يمكنك استكمالها عند استعادة الوصول.</p>
        <div class="flex justify-center gap-2 flex-wrap">
            <x-ui.button variant="outline" :href="route('tools.home')">خدمات المعلم</x-ui.button>
            @if($showPlans)<x-ui.button :href="route('teacher.plans')">استعراض الباقات</x-ui.button>@endif
        </div>
    </section>
</x-platform>
