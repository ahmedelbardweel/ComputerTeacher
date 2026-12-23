<div class="grid md:grid-cols-2 xl:grid-cols-3 gap-3">
    @foreach(App\Services\DocumentCatalog::TYPES as $key => [$name, $icon, $hint])
        @continue(! isset($allowed[$key]))
        <a class="group ds-focus bg-canvas rounded-card border border-line p-4 sm:p-5 hover:border-line-strong transition-colors" href="{{ route('tools.list', $key) }}">
            <div class="flex gap-3 items-center">
                <span class="grid size-10 shrink-0 place-items-center rounded-control bg-brand-saudi-soft text-brand-saudi"><x-icon :name="$icon"/></span>
                <h3 class="font-semibold text-base text-ink">{{ $name }}</h3>
                <span class="ms-auto text-sm text-ink-secondary tabular-nums">{{ $docCounts[$key] ?? 0 }}</span>
            </div>
            <p class="text-sm text-ink-secondary mt-3 leading-6">{{ $hint }}</p>
        </a>
    @endforeach

    @isset($allowed['questions'])
        <a class="ds-focus bg-canvas border border-line rounded-card p-4 sm:p-5 hover:border-line-strong transition-colors" href="{{ route('tools.questions') }}">
            <div class="flex items-center gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-control bg-brand-saudi-soft text-brand-saudi"><x-icon name="categories"/></span>
                <h3 class="font-semibold text-base text-ink">بنك الأسئلة</h3>
                <span class="ms-auto text-sm text-ink-secondary tabular-nums">{{ $questionCount }}</span>
            </div>
            <p class="text-sm text-ink-secondary mt-3 leading-6">احفظ الأسئلة وإجاباتها ووزّع الدرجات حسب المادة.</p>
        </a>
    @endisset

    @isset($allowed['license'])
        <a class="ds-focus bg-brand-saudi rounded-card border border-brand-saudi-deep text-white p-4 sm:p-5 hover:bg-brand-saudi-hover transition-colors" href="{{ route('tools.license.index') }}">
            <div class="flex gap-3 items-center">
                <span class="grid size-10 shrink-0 place-items-center rounded-control bg-white/10"><x-icon name="license.index"/></span>
                <h3 class="font-semibold text-base">دورة الرخصة المهنية</h3>
                <span class="ms-auto"><x-icon name="arrow"/></span>
            </div>
            @if($licenseTotal)
                <div class="mt-2 flex justify-between text-xs"><span>أنجزت {{ $licenseDone }} من {{ $licenseTotal }}</span><bdi>{{ round($licenseDone * 100 / $licenseTotal) }}%</bdi></div>
                <div class="h-1.5 rounded-control bg-white/20 mt-2"><div class="bg-white h-full rounded-control" style="width:{{ $licenseDone * 100 / $licenseTotal }}%"></div></div>
            @else
                <p class="text-sm mt-3 text-white/90">ستظهر الدروس هنا عند نشرها.</p>
            @endif
        </a>
    @endisset

    @foreach($locked as $code => $rule)
        @php([$lockedName, $lockedIcon, $lockedHint] = App\Services\TeacherServices::CATALOG[$code])
        <article class="flex flex-col justify-between bg-canvas rounded-card border border-line p-4 sm:p-5 hover:border-line-strong transition-colors">
            <div>
                <div class="flex gap-3 items-center">
                    <span class="grid size-10 shrink-0 place-items-center rounded-control border border-line bg-surface text-ink-secondary"><x-icon :name="$lockedIcon"/></span>
                    <h3 class="font-semibold text-base text-ink">{{ $lockedName }}</h3>
                    <span class="ms-auto inline-flex items-center gap-1 rounded-control border border-line bg-surface px-2 py-0.5 text-[11px] font-medium text-ink-secondary shrink-0 [&_svg]:size-3.5">
                        <x-icon name="lock"/> للمشتركين
                    </span>
                </div>
                <p class="text-sm text-ink-secondary mt-3 leading-6">{{ $lockedHint }}</p>
            </div>
            <div class="mt-4 pt-3 border-t border-line flex items-center justify-end">
                <x-ui.button variant="saudi" size="sm" :href="route('teacher.plans')">اشترك الآن <x-icon name="arrow"/></x-ui.button>
            </div>
        </article>
    @endforeach
</div>
