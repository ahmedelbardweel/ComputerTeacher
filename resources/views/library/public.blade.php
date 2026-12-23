<header class="my-6 flex flex-wrap justify-between gap-4 items-center">
    <div class="flex gap-4 items-center">
        <span class="grid size-12 shrink-0 place-items-center rounded-card bg-brand-saudi-soft text-brand-saudi"><x-icon name="library"/></span>
        <div>
            <h1 class="font-bold text-2xl">مكتبة الطلاب</h1>
            <p class="mt-1 text-sm text-ink-secondary leading-6">اختر مقررك وحمّل المواد المجانية مباشرة دون تسجيل.</p>
        </div>
    </div>
    <a href="{{ route('visitor.worksheet') }}" class="text-sm font-semibold text-brand-saudi hover:underline">ورقة عمل قابلة للطباعة ↗</a>
</header>
<form action="{{ route('public.library') }}" method="get" data-library-filters class="grid grid-cols-2 md:grid-cols-6 items-end rounded-card border border-line bg-surface p-4 gap-3">
    <label class="text-xs col-span-2 md:col-span-4">البحث في المكتبة
        <input type="search" maxlength="150" name="q" placeholder="ابحث عن مقرر أو درس أو ملف" value="{{ request('q') }}" class="mt-1 ds-focus block w-full rounded-control border border-line bg-canvas px-3 h-10 text-sm">
    </label>
    <div class="col-span-2 flex items-center gap-3 md:justify-end md:order-none order-last">
        <x-ui.button type="submit" class="grow justify-center" variant="saudi">عرض النتائج</x-ui.button>
        <a href="{{ route('public.library') }}" class="text-xs font-semibold px-2 text-ink-secondary hover:underline">مسح الفلاتر</a>
    </div>
    @foreach(['stage'=>['المرحلة',$stages],'grade'=>['الصف',$grades],'course'=>['المقرر',$courses],'category'=>['التصنيف',$categories],'region'=>['المنطقة',$regions]] as $name=>[$label,$choices])
        <label @class(['text-xs min-w-0', 'col-span-2'=>$name==='course'])>{{ $label }}
            <select name="{{ $name }}" class="mt-1 ds-focus block w-full h-10 rounded-control border border-line bg-canvas px-2 text-sm">
                <option value="">الكل</option>
                @foreach($choices as $entry)
                    @php($value = is_object($entry) ? $entry->id : $entry)
                    <option value="{{ $value }}" @selected((string)request($name)===(string)$value)>{{ is_object($entry) ? $entry->name : $entry }}</option>
                @endforeach
            </select>
        </label>
    @endforeach
</form>
<div class="mt-8 mb-4 flex gap-2 items-center">
    <h2 class="ds-section-title">المواد المتاحة</h2>
    <x-ui.badge variant="mint">{{ $cards->total() }}</x-ui.badge>
</div>
<div class="grid md:grid-cols-2 items-start gap-4">
    @forelse($cards as $versions)
        @php($first = $versions->first())
        <article class="rounded-card border border-line bg-canvas min-w-0">
            <header class="p-4">
                <p class="text-xs text-brand-saudi font-semibold break-words">{{ $first->course->grade->stage->name }} · {{ $first->course->grade->name }} · {{ $first->course->name }}</p>
                <h3 class="mt-2 font-bold text-lg break-words">{{ $first->resource_group ?: $first->name }}</h3>
                <p class="text-xs leading-6 text-ink-secondary break-words">{{ $first->category->name }}
                    @if($first->lesson) · {{ $first->lesson->unit->name }} · {{ $first->lesson->name }} @elseif($first->unit) · {{ $first->unit->name }} @endif
                    @if($first->term) · {{ $first->term->academicYear->name }} · {{ $first->term->name }} @endif
                    @if($first->region) · {{ $first->region }} @endif
                </p>
            </header>
            @foreach($versions as $version)
                <div class="flex items-center gap-3 flex-wrap p-4 border-t border-line">
                    <span class="bg-brand-saudi-soft rounded-control px-2 py-1.5 text-xs font-bold text-brand-saudi">{{ $version->formatLabel() }}</span>
                    <div class="flex-1 min-w-24 text-xs leading-5 break-words">
                        @if($first->resource_group)<strong class="block">{{ $version->name }}</strong>@endif
                        {{ App\Models\CourseFile::VARIANTS[$version->variant] }} ·
                        <bdi dir="ltr">{{ $version->external_url ? $version->original_name : Illuminate\Support\Number::fileSize($version->size,1) }}</bdi>
                    </div>
                    <x-ui.button size="sm" variant="saudi" :href="route('public.download',$version)" data-turbo="false" rel="noreferrer" aria-label="{{ $version->external_url?'فتح':'تحميل' }} {{ $version->name }}">
                        @if($version->external_url)فتح الرابط ↗@else<x-icon name="download"/> تحميل@endif
                    </x-ui.button>
                </div>
            @endforeach
        </article>
    @empty
        <div class="md:col-span-2 rounded-card border border-dashed border-line-strong p-10 text-center">
            <span class="inline-flex text-brand-saudi"><x-icon name="files"/></span>
            <h3 class="my-2 font-semibold">{{ request()->anyFilled(['stage','grade','course','region','category','q']) ? 'لا توجد مواد تطابق اختياراتك' : 'لم تُنشر ملفات في المكتبة بعد' }}</h3>
            <a class="text-sm text-brand-saudi hover:underline" href="{{ request()->anyFilled(['stage','grade','course','region','category','q']) ? route('public.library') : route('visitor.worksheet') }}">{{ request()->anyFilled(['stage','grade','course','region','category','q']) ? 'عرض جميع المواد' : 'جرّب ورقة عمل التفكير الخوارزمي' }}</a>
        </div>
    @endforelse
</div>
<x-pages :items="$cards"/>
