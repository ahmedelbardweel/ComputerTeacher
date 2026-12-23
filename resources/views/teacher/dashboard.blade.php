<x-platform title="لوحة المعلم">
    {{-- Top Saudi Green Welcome & Integrated Search Banner --}}
    <section class="mb-5 overflow-hidden rounded-card border border-brand-saudi-deep/30 bg-brand-saudi text-white">
        <div class="flex flex-col gap-4 px-5 py-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
            <div class="min-w-0">
                <h2 class="text-xl font-bold leading-snug break-words sm:text-2xl">أهلًا، {{ Str::before(auth()->user()->name, ' ') }}</h2>
                <p class="mt-1 text-xs text-white/85 sm:text-sm">اختر مقررك الدراسي للوصول إلى أقسام المحتوى، الملفات، العروض، وأوراق العمل.</p>
            </div>

            <div class="grid grid-cols-3 gap-2 shrink-0 sm:gap-2.5">
                @foreach([
                    ['courses', 'المقررات', $courseCount],
                    ['check', 'المفعّلة', $access->count()],
                    ['files', 'الملفات', $fileCount],
                ] as [$icon, $label, $count])
                    <div class="flex items-center gap-2.5 rounded-control border border-white/15 bg-white/10 px-3 py-2">
                        <span class="hidden sm:grid size-8 shrink-0 place-items-center rounded-control bg-white/15 text-white">
                            <x-icon :name="$icon"/>
                        </span>
                        <div class="min-w-0">
                            <strong class="block text-lg font-bold leading-none tabular-nums">{{ $count }}</strong>
                            <span class="mt-1 block text-[11px] text-white/80">{{ $label }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="border-t border-white/15 bg-brand-saudi-deep/45 px-4 py-3 sm:px-6">
            <form method="get" action="{{ route('teacher.search') }}" class="flex items-center gap-2 rounded-control border border-white/20 bg-canvas p-1.5 text-ink">
                <span class="ps-2 text-brand-saudi shrink-0"><x-icon name="teacher.search"/></span>
                <input
                    class="ds-focus h-8 min-w-0 flex-1 rounded-control bg-transparent px-1.5 text-sm text-ink placeholder:text-ink-muted"
                    type="search"
                    name="q"
                    maxlength="150"
                    required
                    aria-label="البحث الشامل"
                    placeholder="ابحث باسم المقرر، القسم، أو الملف..."
                >
                <x-ui.button type="submit" variant="saudi" size="sm">بحث</x-ui.button>
            </form>
        </div>
    </section>

    @if($pendingInvoice)
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-card border border-line bg-canvas px-4 py-3">
            <p class="text-sm text-ink">لديك طلب بانتظار الدفع لباقة <strong class="text-brand-saudi">{{ $pendingInvoice->plan_name }}</strong></p>
            <x-ui.button variant="outline" size="sm" :href="route('billing.show', $pendingInvoice)">متابعة الطلب <x-icon name="arrow"/></x-ui.button>
        </div>
    @endif

    {{-- 1. Courses Section (Primary Content Hub) --}}
    <section class="mb-6">
        <div class="mb-3.5 flex flex-wrap items-center justify-between gap-2.5">
            <div>
                <h2 class="ds-section-title">المقررات الدراسية</h2>
                <p class="mt-0.5 text-xs text-ink-muted">افتح أي مقرر لاستعراض أقسامه وملفاته الجاهزة للتحميل والمعاينة.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if($lastViewed)
                    <x-ui.button variant="outline" size="sm" :href="route('teacher.history')">تابع من حيث توقفت <x-icon name="arrow"/></x-ui.button>
                @endif
                <x-ui.button variant="outline" size="sm" :href="route('teacher.courses.order')"><x-icon name="sort"/> تخصيص الترتيب</x-ui.button>
                <x-ui.button variant="mint" size="sm" :href="route('teacher.courses')">عرض الكل <x-icon name="arrow"/></x-ui.button>
            </div>
        </div>

        @include('teacher.cards')
    </section>

    {{-- 2. Professional License Course (The Only Dedicated Course) --}}
    @if(isset($allowed['license']) || $locked->has('license'))
        @php($licenseUnlocked = isset($allowed['license']))
        <section>
            <div class="mb-3 flex items-center justify-between gap-2">
                <div>
                    <h2 class="ds-section-title">دورة الرخصة المهنية</h2>
                    <p class="mt-0.5 text-xs text-ink-muted">المسار التدريبي المخصص لمعلمي الحاسب الآلي.</p>
                </div>
            </div>

            <article class="flex flex-wrap items-center justify-between gap-4 rounded-card border {{ $licenseUnlocked ? 'border-brand-saudi-deep bg-brand-saudi text-white' : 'border-line bg-canvas text-ink' }} p-5">
                <div class="flex items-center gap-3.5 min-w-0 flex-1 basis-60">
                    <span class="grid size-11 shrink-0 place-items-center rounded-nav {{ $licenseUnlocked ? 'bg-white/15 text-white' : 'border border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi' }}">
                        <x-icon name="license.index"/>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-base font-bold">دورة الرخصة المهنية لتخصص الحاسب</h3>
                        @if($licenseUnlocked && $licenseTotal)
                            <div class="mt-1.5 flex items-center gap-3 text-xs text-white/90">
                                <span>أنجزت {{ $licenseDone }} من {{ $licenseTotal }} درس</span>
                                <bdi class="tabular-nums font-semibold">{{ round($licenseDone * 100 / $licenseTotal) }}%</bdi>
                            </div>
                            <div class="mt-1.5 h-1.5 max-w-xs overflow-hidden rounded-control bg-white/20">
                                <div class="h-full rounded-control bg-white" style="width: {{ round($licenseDone * 100 / $licenseTotal) }}%"></div>
                            </div>
                        @elseif($licenseUnlocked)
                            <p class="mt-1 text-xs text-white/85">تعلّم بالترتيب الذي يناسبك وتابع دروس وشروحات الرخصة المهنية.</p>
                        @else
                            <p class="mt-1 text-xs text-ink-secondary">متاحة ضمن باقات الاشتراك المخصّصة لدورة الرخصة المهنية.</p>
                        @endif
                    </div>
                </div>

                @if($licenseUnlocked)
                    <x-ui.button variant="white" size="sm" :href="route('tools.license.index')">دخول الدورة <x-icon name="arrow"/></x-ui.button>
                @else
                    <x-ui.button variant="saudi" size="sm" :href="route('teacher.plans')">اشترك الآن <x-icon name="arrow"/></x-ui.button>
                @endif
            </article>
        </section>
    @endif
</x-platform>
