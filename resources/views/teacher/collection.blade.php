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
