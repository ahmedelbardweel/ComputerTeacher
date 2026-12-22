<x-platform title="مكتبة المحتوى">
    <section class="rounded-card bg-white border border-line p-5 sm:p-7">
        <div class="flex flex-wrap gap-4 items-center justify-between">
            <div>
                <h2 class="ds-section-title">مقررات المكتبة</h2>
                <p class="text-ink-secondary mt-2">اختر مقررًا لتنظيم تصنيفاته ووحداته ودروسه ورفع ملفاته.</p>
            </div>
            <x-ui.button variant="cobalt" :href="route('academics.create','courses')"><x-icon name="add"/> إضافة مقرر</x-ui.button>
        </div>
        @if($courses->count() || request()->filled('q'))
            <form method="get" action="{{ route('library') }}" class="flex flex-wrap gap-3 items-center mt-6">
                <input class="ds-focus h-11 px-4 bg-surface rounded-control grow min-w-40" aria-label="اسم المقرر" name="q" type="search" maxlength="120" value="{{ request('q') }}" placeholder="ابحث باسم المقرر">
                <x-ui.button type="submit" variant="obsidian">بحث</x-ui.button>
                @if(request()->filled('q'))<a class="text-brand-cobalt" href="{{ route('library') }}">عرض الكل</a>@endif
            </form>
        @endif
        <div class="mt-6 grid sm:grid-cols-2 xl:grid-cols-3 gap-4">
            @forelse($courses as $course)
                <article class="border border-line rounded-nav p-5 flex flex-col gap-4">
                    <div class="flex justify-between items-center">
                        <span class="bg-brand-cobalt-soft text-brand-cobalt grid place-items-center size-10 rounded-control"><x-icon name="courses"/></span>
                        <x-ui.badge :variant="$course->is_active?'success':'neutral'">{{ $course->is_active?'نشط':'غير نشط' }}</x-ui.badge>
                    </div>
                    <div>
                        <h3 class="ds-section-title break-words">{{ $course->name }}</h3>
                        <p class="text-ink-secondary mt-1 text-sm break-words">{{ $course->grade->stage->name }} · {{ $course->grade->name }}</p>
                    </div>
                    <div class="mt-auto grid grid-cols-2 gap-2 text-sm">
                        @foreach(App\LibrarySection::cases() as $tab)
                            <a href="{{ route('library.index',[$course,$tab]) }}" class="flex justify-between items-center gap-1 p-2 rounded-control bg-surface hover:bg-brand-cobalt-soft">
                                {{ $tab->title() }} <strong>{{ $course->{$tab->value.'_count'} }}</strong>
                            </a>
                        @endforeach
                    </div>
                    <x-ui.button variant="outline" :href="route('library.index',[$course,$course->categories_count?'files':'categories'])">إدارة المحتوى <x-icon name="arrow"/></x-ui.button>
                </article>
            @empty
                <div class="col-span-full text-center py-12 border-t border-line">
                    <div class="size-14 mx-auto grid place-items-center rounded-full text-brand-cobalt bg-brand-cobalt-soft"><x-icon name="library"/></div>
                    @if(request()->filled('q'))
                        <p class="mt-4">لم نعثر على مقرر بهذا الاسم.</p>
                    @else
                        <h3 class="ds-section-title mt-4">ابدأ بإضافة أول مقرر</h3>
                        <p class="text-ink-secondary mt-2 mb-5">أنشئ المرحلة والصف والمقرر في الهيكل الدراسي، ثم أضف المحتوى هنا.</p>
                        <x-ui.button variant="neutral" :href="route('academics.index','stages')">فتح الهيكل الدراسي <x-icon name="arrow"/></x-ui.button>
                    @endif
                </div>
            @endforelse
        </div>
        <x-pages :items="$courses"/>
    </section>
</x-platform>
