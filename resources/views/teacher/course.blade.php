@php
    $selectedCategoryId = $selectedCategoryId ?? (request()->integer('category') ?: null);
    $selectedCategory = $selectedCategoryId ? $categories->firstWhere('id', $selectedCategoryId) : null;
    $pageTitle = $selectedCategory ? $selectedCategory->name.' · '.$course->name : 'محتوى المقرر';
    $routeName = $selectedCategory ? 'teacher.course.category' : 'teacher.course';
    $routeParams = $selectedCategory ? ['course' => $course, 'category' => $selectedCategory->id] : ['course' => $course];
    $base = $routeParams + request()->only(['term', 'q', 'available', 'region']);
    $courseBackParams = ['course' => $course] + request()->only(['term', 'region']);
    $categoryLinkParams = request()->only(['term', 'region']);
    $selectedTitle = request()->filled('file')
        ? 'الملف المحدد'
        : ($lesson?->name ?? $unit?->name ?? $selectedCategory?->name ?? 'جميع ملفات المقرر');
    $termGrants = $access->get($course->id);
@endphp

<x-platform :title="$pageTitle">
    {{-- Breadcrumb --}}
    <nav aria-label="مسار المقرر" class="mb-4 flex flex-wrap items-center gap-2 text-xs font-medium text-ink-muted">
        <a class="text-brand-saudi hover:underline" href="{{ route('teacher.courses') }}">المقررات الدراسية</a>
        <span>/</span>
        <a href="{{ route('teacher.course', $courseBackParams) }}" class="text-brand-saudi hover:underline break-words">{{ $course->name }}</a>
        @if($selectedCategory)
            <span>/</span>
            <a href="{{ route('teacher.course.category', ['course' => $course, 'category' => $selectedCategory->id] + $categoryLinkParams) }}" @class(['hover:underline', 'text-ink font-semibold' => ! $unit && ! $lesson, 'text-brand-saudi' => (bool) ($unit || $lesson)])>{{ $selectedCategory->name }}</a>
        @endif
        @if($unit)
            <span>/</span>
            <a class="text-brand-saudi hover:underline" href="{{ route($routeName, $base + ['unit' => $unit->id]) }}">{{ $unit->name }}</a>
        @endif
        @if($lesson)
            <span>/</span>
            <span class="text-ink">{{ $lesson->name }}</span>
        @endif
    </nav>

    @if($selectedCategory)
        {{-- Dedicated Category Page Header --}}
        @php
            $isSelectedStarred = in_array($selectedCategory->id, $favoriteCategoryIds ?? [], true);
            $selectedStarLabel = $isSelectedStarred ? 'إزالة القسم من المفضلة' : 'إضافة القسم إلى المفضلة';
        @endphp
        <section class="mb-5 flex flex-wrap items-center justify-between gap-4 rounded-card border border-brand-saudi-deep/30 bg-brand-saudi px-5 py-5 text-white sm:px-6">
            <div class="min-w-0">
                <a href="{{ route('teacher.course', $courseBackParams) }}" class="inline-flex items-center gap-1.5 rounded-control border border-white/20 bg-white/10 px-2.5 py-1 text-xs font-semibold text-white transition hover:bg-white/20">
                    <span class="rotate-180 inline-flex [&_svg]:size-3.5"><x-icon name="arrow"/></span>
                    العودة إلى أقسام المقرر
                </a>
                <p class="mt-2.5 text-xs text-white/80 break-words">{{ $course->grade->stage->name }} · {{ $course->grade->name }} · {{ $course->name }}</p>
                <h2 class="mt-1 text-xl font-bold break-words sm:text-2xl">{{ $selectedCategory->name }}</h2>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <form method="post" action="{{ route('teacher.favorite-category', $selectedCategory->id) }}">
                    @csrf
                    @method($isSelectedStarred ? 'DELETE' : 'PUT')
                    <button
                        type="submit"
                        title="{{ $selectedStarLabel }}"
                        aria-label="{{ $selectedStarLabel }} · {{ $selectedCategory->name }}"
                        aria-pressed="{{ $isSelectedStarred ? 'true' : 'false' }}"
                        @class([
                            'ds-focus inline-flex h-10 cursor-pointer items-center gap-2 rounded-control border px-3.5 text-xs font-semibold transition [&_svg]:size-4',
                            'border-amber-300/60 bg-amber-400/20 text-amber-200 [&_svg]:fill-current' => $isSelectedStarred,
                            'border-white/20 bg-white/10 text-white hover:bg-white/20' => ! $isSelectedStarred,
                        ])
                    >
                        <x-icon name="teacher.favorites"/>
                        <span>{{ $isSelectedStarred ? 'في المفضلة' : 'أضف للمفضلة' }}</span>
                    </button>
                </form>
                <div class="rounded-control border border-white/15 bg-white/10 px-4 py-2 text-center">
                    <strong class="block text-lg font-bold leading-none tabular-nums">{{ $cards->total() }}</strong>
                    <span class="mt-1 block text-[11px] text-white/80">ملف ومورد</span>
                </div>
            </div>
        </section>
    @else
        {{-- Course Header Banner --}}
        <section class="mb-5 flex flex-wrap items-center justify-between gap-4 rounded-card border border-brand-saudi-deep/30 bg-brand-saudi px-5 py-5 text-white sm:px-6">
            <div class="min-w-0">
                <p class="text-xs text-white/80 break-words">{{ $course->grade->stage->name }} · {{ $course->grade->name }}</p>
                <h2 class="mt-1 text-xl font-bold break-words sm:text-2xl">{{ $course->name }}</h2>
            </div>
            <div class="grid grid-cols-3 gap-2.5 text-center shrink-0">
                @foreach([['الأقسام', $categories->count()], ['الوحدات', $course->units_count], ['الملفات', $course->files_count]] as [$label, $count])
                    <div class="rounded-control border border-white/15 bg-white/10 px-3.5 py-2">
                        <strong class="block text-lg font-bold leading-none tabular-nums">{{ $count }}</strong>
                        <span class="mt-1 block text-[11px] text-white/80">{{ $label }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Content Category Cards inside the Course (each card opens its own dedicated page) --}}
        @if($categories->isEmpty())
            <a class="mb-4 inline-flex text-sm text-brand-saudi" href="{{ route('teacher.categories.order', $course) }}">إظهار الأقسام المخفية وتخصيص الترتيب</a>
        @endif
        @if($categories->isNotEmpty())
            <section class="mb-5" aria-label="أقسام محتوى المقرر">
                <div class="mb-2.5 flex items-center justify-between gap-2">
                    <h2 class="ds-section-title">أقسام محتوى المقرر</h2>
                    <x-ui.button variant="outline" size="sm" :href="route('teacher.categories.order',$course)"><x-icon name="sort"/> تخصيص الأقسام</x-ui.button>
                </div>
                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
                    @foreach($categories as $category)
                        @php
                            $isStarred = in_array($category->id, $favoriteCategoryIds ?? [], true);
                            $starLabel = $isStarred ? 'إزالة القسم من المفضلة' : 'إضافة القسم إلى المفضلة';
                        @endphp
                        <div class="flex items-center gap-1.5 rounded-card border border-line bg-canvas px-3 py-2.5 text-ink transition-colors hover:border-line-strong">
                            <a href="{{ route('teacher.course.category', ['course' => $course, 'category' => $category->id] + $categoryLinkParams) }}"
                                class="ds-focus flex min-w-0 flex-1 items-center justify-between gap-2 rounded-control py-0.5">
                                <span class="flex items-center gap-2 min-w-0">
                                    <span class="shrink-0 text-brand-saudi [&_svg]:size-4"><x-icon name="files"/></span>
                                    <span class="truncate text-xs font-bold">{{ $category->name }}</span>
                                </span>
                                <span class="shrink-0 text-xs font-bold tabular-nums text-ink-muted">{{ $category->files_count }}</span>
                            </a>
                            <form method="post" action="{{ route('teacher.favorite-category', $category->id) }}" class="shrink-0">
                                @csrf
                                @method($isStarred ? 'DELETE' : 'PUT')
                                <button
                                    type="submit"
                                    title="{{ $starLabel }}"
                                    aria-label="{{ $starLabel }} · {{ $category->name }}"
                                    aria-pressed="{{ $isStarred ? 'true' : 'false' }}"
                                    @class([
                                        'ds-focus grid size-6 cursor-pointer place-items-center rounded-control transition [&_svg]:size-3.5',
                                        'text-amber-500 [&_svg]:fill-current' => $isStarred,
                                        'text-ink-muted hover:text-amber-500' => ! $isStarred,
                                    ])
                                >
                                    <x-icon name="teacher.favorites"/>
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    @endif

    {{-- Sub-sections (Units & Lessons) + Files Workspace --}}
    <div class="grid items-start gap-4 lg:grid-cols-[17rem_minmax(0,1fr)]">
        <aside class="min-w-0 rounded-card border border-line bg-canvas p-4">
            <h2 class="ds-section-title mb-3">الأقسام الفرعية والوحدات</h2>
            <a href="{{ route($routeName, $base) }}"
                @class([
                    'ds-focus flex items-center gap-2 rounded-control border px-3 py-2 text-xs font-semibold transition-colors',
                    'border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi' => ! $unit,
                    'border-transparent text-ink-secondary hover:bg-surface' => (bool) $unit,
                ])>
                <x-icon name="files"/> جميع الملفات
            </a>

            @forelse($units as $chapter)
                <details class="mt-2 border-t border-line pt-2" @if($unit?->id === $chapter->id || (! $unit && $loop->first)) open @endif>
                    <summary class="cursor-pointer rounded-control px-2 py-1.5 text-xs font-bold text-ink hover:bg-surface break-words">{{ $chapter->name }}</summary>
                    <div class="mt-1 grid gap-1 ps-2 text-xs">
                        <a href="{{ route($routeName, $base + ['unit' => $chapter->id]) }}"
                            @class([
                                'ds-focus rounded-control px-2.5 py-1.5 transition-colors',
                                'bg-brand-saudi-soft font-semibold text-brand-saudi' => $unit?->id === $chapter->id && ! $lesson,
                                'text-ink-secondary hover:bg-surface' => $unit?->id !== $chapter->id || $lesson,
                            ])>
                            كل ملفات القسم
                        </a>
                        @foreach($chapter->lessons as $entry)
                            <a href="{{ route($routeName, $base + ['unit' => $chapter->id, 'lesson' => $entry->id]) }}"
                                @class([
                                    'ds-focus flex items-start gap-2 rounded-control px-2.5 py-1.5 transition-colors',
                                    'bg-brand-saudi-soft font-semibold text-brand-saudi' => $lesson?->id === $entry->id,
                                    'text-ink-secondary hover:bg-surface' => $lesson?->id !== $entry->id,
                                ])>
                                <span class="shrink-0 [&_svg]:size-3.5 mt-0.5"><x-icon name="lessons"/></span>
                                <span class="min-w-0 break-words">{{ $entry->name }}</span>
                            </a>
                        @endforeach
                    </div>
                </details>
            @empty
                <p class="mt-3 text-xs text-ink-muted">لا توجد أقسام فرعية مضافة بعد.</p>
            @endforelse
        </aside>

        <section class="min-w-0 rounded-card border border-line bg-canvas p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-line">
                <h2 class="ds-section-title break-words">{{ $selectedTitle }} <span class="text-xs font-medium text-ink-muted tabular-nums">({{ $cards->total() }})</span></h2>
                @if(request()->anyFilled(['q', 'term', 'available', 'file']) || (! $selectedCategory && request()->filled('category')))
                    <a href="{{ route($routeName, $routeParams + request()->only('unit', 'lesson')) }}" class="text-xs font-semibold text-brand-saudi hover:underline">مسح الفلاتر</a>
                @endif
            </div>

            <form method="get" action="{{ route($routeName, $routeParams) }}" class="flex flex-wrap items-center gap-2.5 border-b border-line py-4">
                @if($unit)<input name="unit" type="hidden" value="{{ $unit->id }}">@endif
                @if($lesson)<input name="lesson" type="hidden" value="{{ $lesson->id }}">@endif
                <input class="ds-focus h-9 min-w-44 flex-1 rounded-control border border-line bg-surface px-3 text-sm focus:border-brand-saudi focus:bg-canvas" type="search" name="q" value="{{ request('q') }}" maxlength="150" placeholder="ابحث باسم الملف أو الدرس..." aria-label="البحث في الملفات">
                @if(! $selectedCategory)
                    <select class="ds-focus h-9 max-w-full rounded-control border border-line bg-surface px-2.5 text-xs sm:max-w-48" name="category" aria-label="قسم المحتوى">
                        <option value="">كل الأقسام</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                @endif
                @if($course->terms->isNotEmpty())
                    <select class="ds-focus h-9 max-w-full rounded-control border border-line bg-surface px-2.5 text-xs sm:max-w-56" name="term" aria-label="الفصل الدراسي">
                        <option value="">كل الفصول</option>
                        @foreach($course->terms as $term)
                            <option value="{{ $term->id }}" @selected(request('term') == $term->id)>{{ $term->academicYear->name }} · {{ $term->name }}{{ $termGrants?->contains($term->id) ? ' · مفعّل' : '' }}</option>
                        @endforeach
                    </select>
                @endif
                @if($regions->isNotEmpty())
                    <select class="ds-focus h-9 max-w-full rounded-control border border-line bg-surface px-2.5 text-xs" name="region" aria-label="المنطقة التعليمية">
                        <option value="">كل المناطق</option>
                        @foreach($regions as $area)
                            <option value="{{ $area }}" @selected($region===$area)>{{ $area }} والملفات العامة</option>
                        @endforeach
                    </select>
                @endif
                <label class="flex cursor-pointer items-center gap-1.5 text-xs text-ink-secondary">
                    <input type="checkbox" class="size-4 accent-brand-saudi" name="available" value="1" @checked(request()->boolean('available'))> المتاح للتحميل
                </label>
                <x-ui.button variant="obsidian" size="sm" type="submit">بحث</x-ui.button>
            </form>

            @forelse($cards as $versions)
                @if($versions->first()?->resource_group)
                    <section class="mt-3 rounded-card border border-line px-4">
                        <h3 class="border-b border-line py-3 text-sm font-bold text-brand-saudi break-words">{{ $versions->first()->resource_group }}</h3>
                        @include('teacher.files', ['recent'=>false, 'files'=>$versions])
                    </section>
                @elseif($versions->isNotEmpty())
                    <div class="border-b border-line">@include('teacher.files', ['recent'=>false, 'files'=>$versions])</div>
                @endif
            @empty
                @include('teacher.files', ['recent'=>false, 'files'=>collect()])
            @endforelse
            <x-pages :items="$cards"/>

            @if($files->contains(fn ($file) => ! $file->downloadableWith($access)))
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-control border border-line bg-surface p-3.5 text-xs text-ink-secondary">
                    <span>لتحميل الملفات المقفلة، اختر باقة تشمل هذا المقرر والفصل الدراسي.</span>
                    <x-ui.button variant="saudi" size="sm" :href="route('teacher.plans')">اشترك الآن <x-icon name="arrow"/></x-ui.button>
                </div>
            @endif
        </section>
    </div>
</x-platform>
