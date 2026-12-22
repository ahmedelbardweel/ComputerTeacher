<x-platform title="خدمات المعلم">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
            <h2 class="text-xl font-semibold">مستنداتي وأدواتي</h2>
            <p class="mt-1 text-sm text-ink-secondary">اختر خدمة للإنشاء أو لاستكمال عمل محفوظ. مستنداتك خاصة بحسابك.</p>
        </div>
        @isset($allowed['report'])
        <x-ui.button :href="route('tools.create','report')"><x-icon name="add"/> تقرير جديد</x-ui.button>
        @endisset
    </div>
    <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-3">
        @foreach(App\Services\DocumentCatalog::TYPES as $key=>[$name,$icon,$hint])
            @continue(!isset($allowed[$key]))
            <a class="group ds-focus bg-canvas rounded-card border border-line p-4 sm:p-5 hover:border-brand-saudi transition-colors" href="{{ route('tools.list',$key) }}">
                <div class="flex gap-3 items-center">
                    <span class="grid size-10 place-items-center rounded-control bg-brand-saudi-soft text-brand-saudi"><x-icon :name="$icon"/></span>
                    <h3 class="font-semibold text-base">{{ $name }}</h3>
                    <span class="ms-auto text-sm text-ink-secondary tabular-nums">{{ $counts[$key]??0 }}</span>
                </div>
                <p class="text-sm text-ink-secondary mt-3 leading-6">{{ $hint }}</p>
            </a>
        @endforeach
        @isset($allowed['questions'])
        <a class="ds-focus bg-canvas border border-line rounded-card p-4 sm:p-5 hover:border-brand-saudi" href="{{ route('tools.questions') }}">
            <div class="flex items-center gap-3">
                <span class="grid size-10 place-items-center rounded-control bg-brand-saudi-soft text-brand-saudi"><x-icon name="categories"/></span>
                <h3 class="font-semibold text-base">بنك الأسئلة</h3>
                <span class="ms-auto text-sm text-ink-secondary">{{ $questions }}</span>
            </div>
            <p class="text-sm text-ink-secondary mt-3 leading-6">احفظ الأسئلة وإجاباتها ووزّع الدرجات حسب المادة.</p>
        </a>
        @endisset
        @isset($allowed['license'])
        <a class="ds-focus bg-brand-saudi rounded-card border border-brand-saudi-deep text-white p-4 sm:p-5" href="{{ route('tools.license.index') }}">
            <div class="flex gap-3 items-center">
                <span class="grid size-10 place-items-center rounded-control bg-white/10"><x-icon name="license.index"/></span>
                <h3 class="font-semibold text-base">دورة الرخصة المهنية</h3>
                <span class="ms-auto"><x-icon name="arrow"/></span>
            </div>
            @if($total)
                <div class="mt-2 flex justify-between text-xs"><span>أنجزت {{ $done }} من {{ $total }}</span><bdi>{{ round($done*100/$total) }}%</bdi></div>
                <div class="h-1.5 rounded-control bg-white/20 mt-2"><div class="bg-white h-full rounded-control" style="width:{{ $done*100/$total }}%"></div></div>
            @else
                <p class="text-sm mt-3 text-white/90">ستظهر الدروس هنا عند نشرها.</p>
            @endif
        </a>
        @endisset
    </div>
    @if(!array_diff_key($allowed,['print'=>true]) && $locked->isEmpty())
        <p class="text-center text-sm text-ink-secondary py-12 border border-line bg-canvas rounded-card">لا توجد خدمات متاحة لحسابك حاليًا.</p>
    @endif
    @if($locked->isNotEmpty())
        <section class="mt-4 rounded-card border border-line bg-canvas p-4 sm:p-5">
            <div class="flex gap-3 flex-wrap justify-between items-center">
                <h2 class="ds-section-title">خدمات تتطلب اشتراكًا مناسبًا</h2>
                <x-ui.button variant="outline" size="sm" :href="route('teacher.plans')">استعراض الباقات</x-ui.button>
            </div>
            <div class="flex flex-wrap gap-2 mt-3">
                @foreach($locked as $code=>$rule)
                    <x-ui.badge variant="neutral">{{ App\Services\TeacherServices::CATALOG[$code][0] }}</x-ui.badge>
                @endforeach
            </div>
        </section>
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
