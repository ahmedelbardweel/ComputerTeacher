<x-platform title="التحميلات">
    <section class="rounded-card bg-canvas border border-line p-4 sm:p-5">
        <div class="flex flex-wrap gap-3 items-center justify-between">
            <div>
                <h2 class="ds-section-title">التحميلات ومقررات المحتوى</h2>
                <p class="text-ink-muted mt-0.5 text-xs">اختر مقررًا لرفع الكتب، العروض التقديمية، الصور، أوراق العمل، والفيديو وتنظيم أقسامه.</p>
            </div>
            <x-ui.button variant="saudi" size="sm" :href="route('academics.create','courses')"><x-icon name="add"/> إضافة مقرر</x-ui.button>
        </div>

        @if($courses->count() || request()->filled('q'))
            <form method="get" action="{{ route('library') }}" class="flex flex-wrap gap-2.5 items-center mt-4">
                <input class="ds-focus h-9 px-3 border border-line bg-surface rounded-control grow min-w-44 text-sm focus:border-brand-saudi focus:bg-canvas" aria-label="اسم المقرر" name="q" type="search" maxlength="120" value="{{ request('q') }}" placeholder="ابحث باسم المقرر...">
                <x-ui.button type="submit" variant="obsidian" size="sm">بحث</x-ui.button>
                @if(request()->filled('q'))<a class="text-xs font-medium text-brand-saudi hover:underline" href="{{ route('library') }}">عرض الكل</a>@endif
            </form>
        @endif

        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
            @forelse($courses as $course)
                <article class="flex flex-col overflow-hidden rounded-card border border-line bg-canvas transition-all hover:border-line-strong min-w-0">
                    <div class="flex flex-1 flex-col gap-3.5 p-4">
                        {{-- Top Row: Icon + Status Badge --}}
                        <div class="flex items-start justify-between gap-2">
                            <span class="size-10 shrink-0 grid place-items-center rounded-nav border border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi">
                                <x-icon name="courses"/>
                            </span>
                            <x-ui.badge :variant="$course->is_active ? 'saudi' : 'warning'">{{ $course->is_active ? 'نشط' : 'غير نشط' }}</x-ui.badge>
                        </div>

                        {{-- Course Title & Stage/Grade --}}
                        <div class="min-w-0">
                            <h3 class="text-base font-bold text-ink break-words">{{ $course->name }}</h3>
                            <p class="mt-0.5 text-xs text-ink-secondary break-words">{{ $course->grade->stage->name }} · {{ $course->grade->name }}</p>
                        </div>

                        {{-- Unified Divided Stats Box (Clickable shortcuts to each section) --}}
                        <div class="mt-auto grid grid-cols-4 divide-x divide-line rtl:divide-x-reverse rounded-control border border-line bg-surface py-2 text-center">
                            @foreach([
                                [App\LibrarySection::Categories, 'التصنيفات', $course->categories_count],
                                [App\LibrarySection::Units, 'الوحدات', $course->units_count],
                                [App\LibrarySection::Lessons, 'الدروس', $course->lessons_count],
                                [App\LibrarySection::Files, 'الملفات', $course->files_count],
                            ] as [$tab, $label, $count])
                                <a href="{{ route('library.index', [$course, $tab]) }}" class="px-1 py-0.5 transition-colors hover:text-brand-saudi">
                                    <strong class="block text-base font-bold text-ink tabular-nums">{{ $count }}</strong>
                                    <span class="block text-[10px] text-ink-muted">{{ $label }}</span>
                                </a>
                            @endforeach
                        </div>

                        {{-- Full-Width Action Button --}}
                        <x-ui.button :variant="$course->is_active ? 'saudi' : 'outline'" size="sm" full :href="route('library.index', [$course, $course->categories_count ? 'files' : 'categories'])">
                            إدارة المحتوى <x-icon name="arrow"/>
                        </x-ui.button>
                    </div>
                </article>
            @empty
                <div class="col-span-full text-center py-12 border-t border-line">
                    <div class="size-12 mx-auto grid place-items-center rounded-card border border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi"><x-icon name="library"/></div>
                    @if(request()->filled('q'))
                        <p class="mt-3 text-sm text-ink-secondary">لم نعثر على مقرر بهذا الاسم.</p>
                    @else
                        <h3 class="ds-section-title mt-3">ابدأ بإضافة أول مقرر</h3>
                        <p class="text-ink-secondary text-xs mt-1.5 mb-4">أنشئ المرحلة والصف والمقرر في الهيكل الدراسي، ثم أضف المحتوى هنا.</p>
                        <x-ui.button variant="saudi" size="sm" :href="route('academics.index','stages')">فتح الهيكل الدراسي <x-icon name="arrow"/></x-ui.button>
                    @endif
                </div>
            @endforelse
        </div>
        <x-pages :items="$courses"/>
    </section>
</x-platform>
