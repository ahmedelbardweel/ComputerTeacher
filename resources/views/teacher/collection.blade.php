<x-platform :title="$favorites?'المفضلة':'سجل التحميلات'">
    <section class="rounded-card bg-canvas border border-line p-4 sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <h2 class="ds-section-title">{{ $favorites?'ملفاتي المفضلة':'عمليات التحميل' }} <x-ui.badge variant="mint">{{ $files->total() }}</x-ui.badge></h2>
            @if(!$favorites && $files->total() && !request()->filled('q'))
                <form action="{{ route('teacher.downloads.clear') }}" method="post" onsubmit="return confirm('مسح سجل التحميلات بالكامل وتصفير عدّاد التحميل؟')">
                    @csrf @method('DELETE')
                    <x-ui.button type="submit" variant="outline" size="sm" class="text-danger">مسح السجل</x-ui.button>
                </form>
            @endif
        </div>
        <form method="get" class="flex gap-2 items-center border-b border-line pb-4">
            <x-ui.input name="q" type="search" maxlength="150" :value="request('q')" aria-label="البحث في السجل" placeholder="ابحث باسم المقرر أو الدرس أو الملف"/>
            <x-ui.button type="submit">بحث</x-ui.button>
            @if(request()->filled('q'))<a class="text-sm text-brand-saudi shrink-0" href="{{ url()->current() }}">مسح</a>@endif
        </form>
        @if($favorites && ($favoriteCategories ?? collect())->isNotEmpty())
            <div class="border-b border-line py-4">
                <h3 class="mb-2.5 text-xs font-bold text-ink-secondary">الأقسام المفضلة</h3>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($favoriteCategories as $favCategory)
                        <div class="flex items-center gap-2 rounded-card border border-line bg-surface/60 px-3 py-2.5 transition hover:border-line-strong">
                            <a href="{{ route('teacher.course.category', ['course' => $favCategory->course_id, 'category' => $favCategory->id]) }}" class="ds-focus min-w-0 flex-1 rounded-control">
                                <span class="block truncate text-xs font-bold text-ink">{{ $favCategory->name }}</span>
                                <span class="block truncate text-[11px] text-ink-muted">{{ $favCategory->course->name }} · {{ $favCategory->files_count }} ملف</span>
                            </a>
                            <form method="post" action="{{ route('teacher.favorite-category', $favCategory->id) }}" class="shrink-0">
                                @csrf @method('DELETE')
                                <button type="submit" title="إزالة القسم من المفضلة" aria-label="إزالة {{ $favCategory->name }} من المفضلة" class="ds-focus grid size-7 cursor-pointer place-items-center rounded-control text-amber-500 transition hover:bg-canvas [&_svg]:size-4 [&_svg]:fill-current">
                                    <x-icon name="teacher.favorites"/>
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
        @if($files->count())
            @include('teacher.files',['recent'=>true])
        @else
            <div class="py-12 text-center">
                <p class="mb-4 text-sm text-ink-secondary">{{ request()->filled('q')?'لا توجد نتائج مطابقة.':($favorites?'اضغط النجمة بجانب أي ملف لحفظه هنا.':'ستظهر هنا الملفات بعد تحميلها.') }}</p>
                <x-ui.button variant="outline" :href="route('teacher.courses')">تصفّح المقررات</x-ui.button>
            </div>
        @endif
        <x-pages :items="$files"/>
    </section>
</x-platform>
