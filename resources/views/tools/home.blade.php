<x-platform title="خدمات المعلم">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
            <h2 class="text-xl font-semibold">مستنداتي وأدواتي</h2>
            <p class="mt-1 text-sm text-ink-secondary">
                اختر خدمة للإنشاء أو لاستكمال عمل محفوظ. مستنداتك خاصة بحسابك.
                @if($locked->isNotEmpty())
                    <span class="text-ink-muted">تتوفر خدمات تتطلب اشتراكًا مناسبًا بالضغط على «اشترك الآن».</span>
                @endif
            </p>
        </div>
        @isset($allowed['report'])
            <x-ui.button :href="route('tools.create','report')"><x-icon name="add"/> تقرير جديد</x-ui.button>
        @endisset
    </div>

    @if(array_diff_key($allowed, ['print' => true]) || $locked->isNotEmpty())
        @include('tools.cards', [
            'docCounts' => $counts,
            'questionCount' => $questions,
            'licenseTotal' => $total,
            'licenseDone' => $done,
        ])
    @else
        <p class="text-center text-sm text-ink-secondary py-12 border border-line bg-canvas rounded-card">لا توجد خدمات متاحة لحسابك حاليًا.</p>
    @endif

    @if($recent->isNotEmpty())
        <section class="mt-4 rounded-card border border-line bg-canvas p-4 sm:p-5">
            <h2 class="ds-section-title pb-3 border-b border-line">آخر المستندات</h2>
            <div class="divide-y divide-line">
                @foreach($recent as $entry)
                    <a href="{{ route('tools.show',[$entry->kind,$entry->id]) }}" class="ds-focus flex gap-3 flex-wrap items-center py-3 text-sm hover:text-brand-saudi">
                        <x-ui.badge variant="mint">{{ App\Services\DocumentCatalog::TYPES[$entry->kind][3] }}</x-ui.badge>
                        <span class="break-words min-w-0 grow">{{ $entry->title }}</span>
                        <bdi class="text-xs text-ink-secondary">{{ substr($entry->updated_at,0,16) }}</bdi><x-icon name="arrow"/>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</x-platform>
