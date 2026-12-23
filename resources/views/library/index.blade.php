@use('App\LibrarySection')
@php
    $steps = LibrarySection::cases();
    $currentIndex = array_search($section, $steps, true);
    $nextStep = $steps[$currentIndex + 1] ?? null;
    $stepProgress = count($steps) > 1 ? round(($currentIndex / (count($steps) - 1)) * 100) : 0;
@endphp
<x-platform title="التحميلات">
    <div class="flex flex-wrap gap-3 justify-between items-center mb-4">
        <div class="min-w-0">
            <h2 class="text-lg font-bold break-words">{{ $course->name }}</h2>
            <p class="text-ink-secondary text-xs">{{ $course->grade->stage->name }} · {{ $course->grade->name }}</p>
        </div>
        <a href="{{ route('library') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-saudi hover:underline"><x-icon name="library"/> تغيير المقرر</a>
    </div>

    {{-- 4-Step Library Cards + Vertical Stems & Filled Horizontal Stage Track --}}
    <nav aria-label="خطوات إدارة محتوى المقرر" class="mb-5">
        <div class="grid grid-cols-2 xl:grid-cols-4 gap-3">
            @foreach($steps as $index => $tab)
                @php
                    $isCurrent = $section === $tab;
                    $isDone = $counts[$tab->value] > 0;
                    $stemActive = $isCurrent || $index <= $currentIndex || $isDone;
                    $prevFilled = $index > 0 && $index <= $currentIndex;
                    $nextFilled = ! $loop->last && $index < $currentIndex;
                    $prevSoft = $index > 0 && ! $prevFilled && $counts[$steps[$index - 1]->value] > 0 && $isDone;
                    $nextSoft = ! $loop->last && ! $nextFilled && $isDone && $counts[$steps[$index + 1]->value] > 0;
                @endphp
                <div class="flex flex-col">
                    <a href="{{ route('library.index',[$course,$tab]) }}" @if($isCurrent) aria-current="page" @endif
                        @class([
                            'ds-focus p-4 flex flex-col gap-3 rounded-nav border transition-colors',
                            'bg-brand-saudi border-brand-saudi text-white' => $isCurrent,
                            'bg-canvas border-line hover:border-line-strong' => ! $isCurrent,
                        ])>
                        <div class="flex items-center justify-between">
                            <span @class(['text-brand-saudi' => ! $isCurrent, 'text-white' => $isCurrent])><x-icon :name="$tab->value"/></span>
                            <strong class="text-xl font-semibold tabular-nums">{{ $counts[$tab->value] }}</strong>
                        </div>
                        <span class="font-medium">{{ $tab->title() }}</span>
                    </a>

                    <div class="hidden xl:flex flex-col items-center">
                        <span @class([
                            '-mt-px h-5 w-[2px] transition-colors',
                            'bg-brand-saudi' => $stemActive,
                            'bg-line-strong' => ! $stemActive,
                        ])></span>

                        <div class="relative flex h-3.5 w-full items-center justify-center">
                            @if($index > 0)
                                <div class="absolute start-[-6px] h-2 w-[calc(50%+6px)] border-y border-line bg-surface overflow-hidden">
                                    @if($prevFilled)
                                        <div class="h-full w-full bg-brand-saudi transition-all duration-300"></div>
                                    @elseif($prevSoft)
                                        <div class="h-full w-full bg-brand-saudi/35 transition-all duration-300"></div>
                                    @endif
                                </div>
                            @endif

                            @if(! $loop->last)
                                <div class="absolute end-[-6px] h-2 w-[calc(50%+6px)] border-y border-line bg-surface overflow-hidden">
                                    @if($nextFilled)
                                        <div class="h-full w-full bg-brand-saudi transition-all duration-300"></div>
                                    @elseif($nextSoft)
                                        <div class="h-full w-full bg-brand-saudi/35 transition-all duration-300"></div>
                                    @endif
                                </div>
                            @endif

                            <a href="{{ route('library.index',[$course,$tab]) }}" aria-label="مرحلة {{ $index + 1 }}: {{ $tab->title() }}"
                                @class([
                                    'relative z-10 size-3.5 rounded-full border-2 transition-all',
                                    'bg-brand-saudi border-brand-saudi ring-4 ring-brand-saudi-soft' => $isCurrent,
                                    'bg-brand-saudi border-brand-saudi' => ! $isCurrent && ($index < $currentIndex || $isDone),
                                    'bg-canvas border-line-strong hover:border-line-strong' => ! $isCurrent && ! ($index < $currentIndex || $isDone),
                                ])></a>
                        </div>

                        <a href="{{ route('library.index',[$course,$tab]) }}" @class([
                            'mt-1.5 text-[11px] font-semibold transition-colors',
                            'text-brand-saudi' => $isCurrent,
                            'text-ink-secondary hover:text-brand-saudi' => ! $isCurrent,
                        ])>مرحلة {{ $index + 1 }}</a>
                    </div>
                </div>
            @endforeach
        </div>
    </nav>

    @php
        $files = $section===LibrarySection::Files;
        $lessons = $section===LibrarySection::Lessons;
        $needsCategory = $files && $categories->isEmpty();
        $needsUnit = $lessons && $units->isEmpty();
        $filtered = request()->anyFilled(['q','category','unit','term','lesson','status','public']);
    @endphp
    @if($section === LibrarySection::Categories)
        <details class="mb-4 rounded-card border border-brand-saudi-border bg-brand-saudi-soft p-4">
            <summary class="cursor-pointer text-sm font-bold text-brand-saudi">إضافة تصنيفات جاهزة · {{ count($presets) }} تصنيفًا</summary>
            <form class="mt-3" method="post" action="{{ route('library.presets',$course) }}">
                @csrf
                <p class="text-xs leading-6 text-ink-secondary mb-3">اختر التصنيفات المناسبة للمقرر. تُستبعد الأسماء المكررة وتبقى الملفات الحالية كما هي.</p>
                <label class="text-sm font-semibold"><input type="checkbox" data-all-presets class="accent-brand-saudi"> تحديد الكل</label>
                <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-2 my-4">
                    @foreach($presets as $preset)
                        <label class="flex items-center gap-2 text-xs rounded-control bg-canvas border border-line p-2.5">
                            <input type="checkbox" name="names[]" value="{{ $preset }}" class="accent-brand-saudi">{{ $preset }}
                        </label>
                    @endforeach
                </div>
                <x-ui.button type="submit" size="sm">إضافة المحدد</x-ui.button>
            </form>
        </details>
    @elseif($files)
        <div class="mb-3 flex flex-wrap gap-4 text-xs font-semibold text-brand-saudi">
            <a href="{{ route('public.library',['course'=>$course]) }}">معاينة مكتبة الطلاب ↗</a>
            <a href="{{ route('library.index',[$course,$section,'public'=>1]) }}">عرض المنشور للطلاب</a>
        </div>
    @endif
    <section class="bg-canvas border border-line rounded-card p-4 sm:p-5">
        <div class="flex flex-wrap gap-3 items-center justify-between">
            <div>
                <h2 class="ds-section-title">{{ $section->title() }}</h2>
                <p class="text-xs text-ink-muted mt-0.5">
                    {{ match($section) {
                        LibrarySection::Categories=>'قسّم ملفات المقرر حسب نوع المحتوى، مثل التحضير والعروض وأوراق العمل.',
                        LibrarySection::Units=>'أضف وحدات المقرر حسب ترتيبها في المنهج.',
                        LibrarySection::Lessons=>'اختر الوحدة التي ينتمي إليها كل درس.',
                        LibrarySection::Files=>'ارفع ملفات المقرر وحدّد التصنيف والفصل والإتاحة.',
                    } }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                @if($nextStep)
                    <x-ui.button variant="outline" size="sm" :href="route('library.index',[$course,$nextStep])">التالي: {{ $nextStep->title() }} <x-icon name="arrow"/></x-ui.button>
                @endif
                @unless($needsCategory || $needsUnit)
                    <x-ui.button variant="saudi" size="sm" :href="route('library.create',[$course,$section]+request()->only('category','unit','lesson','term'))">
                        <x-icon :name="$files?'upload':'add'"/> {{ $files?'رفع ملفات':'إضافة '.$section->singular() }}
                    </x-ui.button>
                @endunless
            </div>
        </div>
        @if($counts[$section->value] || $filtered)
            <form action="{{ route('library.index',[$course,$section]) }}" class="flex flex-wrap items-center gap-2 mt-4">
                <input name="q" value="{{ request('q') }}" placeholder="ابحث باسم {{ $section->singular() }}..." aria-label="البحث" maxlength="150" type="search" class="grow min-w-40 ds-focus border border-line bg-surface h-9 px-3 text-xs rounded-control focus:border-brand-saudi focus:bg-canvas">
                @if($files)
                    <select name="category" aria-label="التصنيف" class="ds-focus h-9 border border-line bg-surface px-3 text-xs rounded-control max-w-full sm:max-w-52">
                        <option value="">كل التصنيفات</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(request('category')==$category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                @endif
                @if($files || $lessons)
                    <select name="unit" aria-label="الوحدة" class="ds-focus h-9 border border-line bg-surface px-3 text-xs rounded-control max-w-full sm:max-w-52">
                        <option value="">كل الوحدات</option>
                        @foreach($units as $unit)<option value="{{ $unit->id }}" @selected(request('unit')==$unit->id)>{{ $unit->name }}</option>@endforeach
                    </select>
                @endif
                @if($files)
                    <select name="lesson" aria-label="الدرس" class="ds-focus h-9 border border-line bg-surface px-3 text-xs rounded-control max-w-full sm:max-w-52">
                        <option value="">كل الدروس</option>
                        @foreach($units as $unit)
                            <optgroup label="{{ $unit->name }}">
                                @foreach($unit->lessons as $lesson)<option value="{{ $lesson->id }}" @selected(request('lesson')==$lesson->id)>{{ $lesson->name }}</option>@endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @if($terms->isNotEmpty())
                        <select name="term" aria-label="الفصل" class="ds-focus h-9 border border-line bg-surface px-3 text-xs rounded-control max-w-full sm:max-w-52">
                            <option value="">كل الفصول</option>
                            @foreach($terms as $term)<option value="{{ $term->id }}" @selected(request('term')==$term->id)>{{ $term->academicYear->name }} · {{ $term->name }}</option>@endforeach
                        </select>
                    @endif
                @endif
                <select name="status" aria-label="الحالة" class="ds-focus h-9 border border-line bg-surface px-3 text-xs rounded-control">
                    <option value="">كل الحالات</option>
                    <option value="active" @selected(request('status')==='active')>نشط</option>
                    <option value="inactive" @selected(request('status')==='inactive')>غير نشط</option>
                </select>
                <x-ui.button type="submit" variant="obsidian" size="sm">بحث</x-ui.button>
                @if($filtered)<a class="text-xs font-medium text-brand-saudi px-2 hover:underline" href="{{ route('library.index',[$course,$section]) }}">مسح الفلاتر</a>@endif
            </form>
        @endif
        <div class="mt-4 border-t border-line divide-y divide-line">
            @forelse($items as $item)
                <article class="flex items-center flex-wrap gap-3 py-3.5">
                    <span class="border border-line bg-surface text-xs font-semibold rounded-control px-2.5 py-1.5">{{ $item->position }}</span>
                    <div class="min-w-0 flex-1 basis-44">
                        <h3 class="font-semibold text-base break-words">{{ $item->name }}</h3>
                        @if($files)
                            <p class="text-ink-secondary text-xs break-words">{{ $item->category->name }} · {{ $item->lesson ? $item->lesson->unit->name.' / '.$item->lesson->name : ($item->unit?->name ?? 'المقرر كاملًا') }}</p>
                            <p class="text-ink-secondary text-xs">{{ $item->term ? $item->term->academicYear->name.' · '.$item->term->name : 'كل الفصول' }}</p>
                            <p class="text-xs text-ink-muted break-all"><bdi>{{ $item->original_name }}</bdi> @unless($item->external_url) · <bdi dir="ltr">{{ Illuminate\Support\Number::fileSize($item->size,1) }}</bdi>@endunless</p>
                            <p class="text-xs text-ink-secondary break-words">{{ $item->resource_group }} · {{ App\Models\CourseFile::VARIANTS[$item->variant] }} · {{ $item->region ?: 'كل المناطق' }}</p>
                            @if($item->is_public)<x-ui.badge variant="mint">مكتبة الطلاب</x-ui.badge>@endif
                        @elseif($lessons)
                            <p class="text-ink-secondary text-xs">{{ $item->unit->name }}</p>
                        @endif
                    </div>
                    @if($files)
                        <x-ui.badge :variant="$item->is_free?'mint':'neutral'">{{ $item->is_free?'مجاني':'للمشتركين' }}</x-ui.badge>
                    @elseif($section===LibrarySection::Units)
                        <a class="text-brand-saudi text-xs font-medium hover:underline" href="{{ route('library.index',[$course,'lessons','unit'=>$item->id]) }}">الدروس ({{ $item->lessons_count }})</a>
                        <a class="text-brand-saudi text-xs font-medium hover:underline" href="{{ route('library.index',[$course,'files','unit'=>$item->id]) }}">ملفات الوحدة</a>
                    @else
                        <a class="text-brand-saudi text-xs font-medium hover:underline" href="{{ route('library.index',[$course,'files',($lessons?'lesson':'category')=>$item->id]) }}">الملفات ({{ $item->files_count }})</a>
                    @endif
                    <x-ui.badge :variant="$item->is_active?'success':'neutral'">{{ $item->is_active?'نشط':'غير نشط' }}</x-ui.badge>
                    <div class="flex gap-2 items-center">
                        @if($files)
                            <x-ui.button size="sm" variant="neutral" data-turbo="false" :href="route('library.download',[$course,$item->id])"><x-icon name="download"/> {{ $item->external_url ? 'فتح الرابط' : 'تنزيل' }}</x-ui.button>
                        @endif
                        <x-ui.button size="sm" variant="neutral" :href="route('library.edit',[$course,$section,$item->id])"><x-icon name="edit"/> تعديل</x-ui.button>
                        <button type="button" class="ds-focus cursor-pointer p-1.5 rounded-control border border-transparent text-danger hover:border-red-200 hover:bg-danger-soft" aria-label="حذف {{ $item->name }}"
                                data-delete="{{ route('library.destroy',[$course,$section,$item->id]) }}" data-name="{{ $item->name }}"><x-icon name="trash"/></button>
                    </div>
                </article>
            @empty
                <div class="py-10 text-center">
                    <div class="mx-auto size-12 grid place-items-center rounded-card border border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi mb-3"><x-icon :name="$section->value"/></div>
                    @if($needsCategory || $needsUnit)
                        <p class="mb-3 text-sm">{{ $needsCategory?'أضف تصنيفًا للمقرر قبل رفع الملفات.':'أضف وحدة للمقرر قبل إنشاء الدروس.' }}</p>
                        <x-ui.button variant="saudi" :href="route('library.create',[$course,$needsCategory?'categories':'units'])">{{ $needsCategory?'إضافة تصنيف':'إضافة وحدة' }}</x-ui.button>
                    @elseif($filtered)
                        <p class="text-sm">لا توجد نتائج مطابقة للبحث.</p>
                    @else
                        <p class="text-sm">لم تتم إضافة أي {{ $section->singular() }} بعد.</p>
                    @endif
                </div>
            @endforelse
        </div>
        <x-pages :items="$items"/>
    </section>
    <x-confirm-delete/>
</x-platform>
