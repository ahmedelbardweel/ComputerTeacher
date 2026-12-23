<x-platform title="المقررات الدراسية">
    @php
        $stageBaseQuery = request()->except(['stage', 'page']);
        $totalStageCourses = $stageCourseCounts->sum();
    @endphp

    {{-- Step 1: Educational Stages Selector Cards (المراحل الدراسية أولاً) --}}
    @if($stages->isNotEmpty())
        <section class="mb-5" aria-label="المراحل الدراسية">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="ds-section-title">المراحل الدراسية</h2>
                    <p class="mt-0.5 text-xs text-ink-muted">اختر المرحلة الدراسية لعرض المقررات التابعة لها مباشرة.</p>
                </div>
                @if($selectedStage)
                    <a href="{{ route('teacher.courses', $stageBaseQuery) }}" class="text-xs font-semibold text-brand-saudi hover:underline">
                        عرض جميع المراحل
                    </a>
                @endif
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                {{-- All Stages Card --}}
                <a
                    href="{{ route('teacher.courses', $stageBaseQuery) }}"
                    @class([
                        'ds-focus flex items-center gap-3 rounded-card border p-4 transition-colors',
                        'border-brand-saudi bg-brand-saudi text-white' => ! $selectedStage,
                        'border-line bg-canvas text-ink hover:border-line-strong' => (bool) $selectedStage,
                    ])
                >
                    <span @class([
                        'grid size-10 shrink-0 place-items-center rounded-nav border [&_svg]:size-5',
                        'border-white/20 bg-white/15 text-white' => ! $selectedStage,
                        'border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi' => (bool) $selectedStage,
                    ])>
                        <x-icon name="stages"/>
                    </span>
                    <div class="min-w-0">
                        <strong class="block truncate text-sm font-bold">جميع المراحل</strong>
                        <span @class([
                            'mt-0.5 block text-xs tabular-nums',
                            'text-white/85' => ! $selectedStage,
                            'text-ink-muted' => (bool) $selectedStage,
                        ])>
                            {{ $totalStageCourses }} مقرر
                        </span>
                    </div>
                </a>

                {{-- Individual Stage Cards --}}
                @foreach($stages as $stage)
                    @php
                        $isStageActive = $selectedStage?->id === $stage->id;
                        $stageCoursesCount = (int) ($stageCourseCounts[$stage->id] ?? 0);
                    @endphp
                    <a
                        href="{{ route('teacher.courses', $stageBaseQuery + ['stage' => $stage->id]) }}"
                        @class([
                            'ds-focus flex items-center gap-3 rounded-card border p-4 transition-colors',
                            'border-brand-saudi bg-brand-saudi text-white' => $isStageActive,
                            'border-line bg-canvas text-ink hover:border-line-strong' => ! $isStageActive,
                        ])
                    >
                        <span @class([
                            'grid size-10 shrink-0 place-items-center rounded-nav border [&_svg]:size-5',
                            'border-white/20 bg-white/15 text-white' => $isStageActive,
                            'border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi' => ! $isStageActive,
                        ])>
                            <x-icon name="grades"/>
                        </span>
                        <div class="min-w-0">
                            <strong class="block truncate text-sm font-bold">{{ $stage->name }}</strong>
                            <span @class([
                                'mt-0.5 block text-xs tabular-nums',
                                'text-white/85' => $isStageActive,
                                'text-ink-muted' => ! $isStageActive,
                            ])>
                                {{ $stageCoursesCount }} مقرر · {{ $stage->grades_count }} صف
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Compact Search & Filter Bar --}}
    <form action="{{ route('teacher.courses') }}" class="mb-5 flex flex-wrap items-center gap-2.5 rounded-card border border-line bg-canvas p-4">
        @if($selectedStage)
            <input type="hidden" name="stage" value="{{ $selectedStage->id }}">
        @endif
        <input
            class="ds-focus h-10 min-w-44 grow rounded-control border border-line bg-surface px-3.5 text-sm focus:border-brand-saudi focus:bg-canvas"
            aria-label="اسم المقرر أو الصف"
            placeholder="ابحث باسم المقرر أو الصف..."
            name="q"
            type="search"
            maxlength="120"
            value="{{ request('q') }}"
        >
        <select name="term" aria-label="الفصل الدراسي" class="ds-focus h-10 max-w-full rounded-control border border-line bg-surface px-3 text-xs sm:max-w-60">
            <option value="">كل الفصول</option>
            @foreach($terms as $term)
                <option value="{{ $term->id }}" @selected(request('term') == $term->id)>{{ $term->academicYear->name }} · {{ $term->name }}</option>
            @endforeach
        </select>
        <label class="flex cursor-pointer items-center gap-2 text-xs text-ink-secondary">
            <input type="checkbox" name="activated" value="1" class="size-4 accent-brand-saudi" @checked(request()->boolean('activated'))> المفعّلة فقط
        </label>
        <x-ui.button variant="saudi" size="sm" type="submit">بحث</x-ui.button>
        <x-ui.button variant="outline" size="sm" :href="route('teacher.courses.order')"><x-icon name="sort"/> تخصيص الترتيب</x-ui.button>
        @if(request()->anyFilled(['q', 'stage', 'term', 'activated']))
            <a class="text-xs font-semibold text-brand-saudi hover:underline" href="{{ route('teacher.courses') }}">مسح الفلاتر</a>
        @endif
    </form>

    {{-- Step 2: Courses for Selected Stage (or All Stages) --}}
    <section aria-label="المقررات الدراسية">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 class="ds-section-title">
                {{ $selectedStage ? 'مقررات ' . $selectedStage->name : 'جميع المقررات الدراسية' }}
                <span class="text-xs font-medium text-ink-muted tabular-nums">({{ $courses->total() }})</span>
            </h2>
        </div>

        @include('teacher.cards')
        <x-pages :items="$courses"/>
    </section>
</x-platform>
