@use('App\LibrarySection')
<x-platform title="مكتبة المحتوى">
    <div class="flex flex-wrap gap-3 justify-between items-center mb-5">
        <div class="min-w-0">
            <h2 class="text-xl font-semibold break-words">{{ $course->name }}</h2>
            <p class="text-ink-secondary text-sm">{{ $course->grade->stage->name }} · {{ $course->grade->name }}</p>
        </div>
        <a href="{{ route('library') }}" class="flex gap-2 text-brand-cobalt"><x-icon name="library"/> تغيير المقرر</a>
    </div>
    <nav aria-label="أقسام المحتوى" class="grid grid-cols-2 xl:grid-cols-4 gap-3 mb-6">
        @foreach(LibrarySection::cases() as $tab)
            <a href="{{ route('library.index',[$course,$tab]) }}" @if($section===$tab) aria-current="page" @endif
                @class(['ds-focus p-4 flex flex-col gap-3 rounded-nav border',
                    'bg-brand-cobalt border-brand-cobalt text-white'=>$section===$tab,
                    'bg-white border-line hover:border-brand-cobalt-border'=>$section!==$tab])>
                <div class="flex items-center justify-between">
                    <span @class(['text-brand-cobalt'=>$section!==$tab])><x-icon :name="$tab->value"/></span>
                    <strong class="text-xl font-semibold">{{ $counts[$tab->value] }}</strong>
                </div>
                <span class="font-medium">{{ $tab->title() }}</span>
            </a>
        @endforeach
    </nav>
    @php
        $files = $section===LibrarySection::Files;
        $lessons = $section===LibrarySection::Lessons;
        $needsCategory = $files && $categories->isEmpty();
        $needsUnit = $lessons && $units->isEmpty();
        $filtered = request()->anyFilled(['q','category','unit','term','lesson','status']);
    @endphp
    <section class="bg-white border border-line rounded-card p-5 sm:p-7">
        <div class="flex flex-wrap gap-4 items-center justify-between">
            <div>
                <h2 class="ds-section-title">{{ $section->title() }}</h2>
                <p class="text-sm text-ink-secondary mt-1">
                    {{ match($section) {
                        LibrarySection::Categories=>'قسّم ملفات المقرر حسب نوع المحتوى، مثل التحضير والعروض وأوراق العمل.',
                        LibrarySection::Units=>'أضف وحدات المقرر حسب ترتيبها في المنهج.',
                        LibrarySection::Lessons=>'اختر الوحدة التي ينتمي إليها كل درس.',
                        LibrarySection::Files=>'ارفع ملفات المقرر وحدّد التصنيف والفصل والإتاحة.',
                    } }}
                </p>
            </div>
            @unless($needsCategory || $needsUnit)
                <x-ui.button variant="cobalt" :href="route('library.create',[$course,$section]+request()->only('category','unit','lesson','term'))">
                    <x-icon :name="$files?'upload':'add'"/> {{ $files?'رفع ملفات':'إضافة '.$section->singular() }}
                </x-ui.button>
            @endunless
        </div>
        @if($counts[$section->value] || $filtered)
            <form action="{{ route('library.index',[$course,$section]) }}" class="flex flex-wrap items-center gap-2 mt-6">
                <input name="q" value="{{ request('q') }}" placeholder="ابحث بالاسم" aria-label="البحث" maxlength="150" type="search" class="grow min-w-40 ds-focus bg-surface h-11 px-4 rounded-control">
                @if($files)
                    <select name="category" aria-label="التصنيف" class="ds-focus h-11 bg-surface px-3 rounded-control max-w-full sm:max-w-52">
                        <option value="">كل التصنيفات</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(request('category')==$category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                @endif
                @if($files || $lessons)
                    <select name="unit" aria-label="الوحدة" class="ds-focus h-11 bg-surface px-3 rounded-control max-w-full sm:max-w-52">
                        <option value="">كل الوحدات</option>
                        @foreach($units as $unit)<option value="{{ $unit->id }}" @selected(request('unit')==$unit->id)>{{ $unit->name }}</option>@endforeach
                    </select>
                @endif
                @if($files)
                    <select name="lesson" aria-label="الدرس" class="ds-focus h-11 bg-surface px-3 rounded-control max-w-full sm:max-w-52">
                        <option value="">كل الدروس</option>
                        @foreach($units as $unit)
                            <optgroup label="{{ $unit->name }}">
                                @foreach($unit->lessons as $lesson)<option value="{{ $lesson->id }}" @selected(request('lesson')==$lesson->id)>{{ $lesson->name }}</option>@endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @if($terms->isNotEmpty())
                        <select name="term" aria-label="الفصل" class="ds-focus h-11 bg-surface px-3 rounded-control max-w-full sm:max-w-52">
                            <option value="">كل الفصول</option>
                            @foreach($terms as $term)<option value="{{ $term->id }}" @selected(request('term')==$term->id)>{{ $term->academicYear->name }} · {{ $term->name }}</option>@endforeach
                        </select>
                    @endif
                @endif
                <select name="status" aria-label="الحالة" class="ds-focus h-11 bg-surface px-3 rounded-control">
                    <option value="">كل الحالات</option>
                    <option value="active" @selected(request('status')==='active')>نشط</option>
                    <option value="inactive" @selected(request('status')==='inactive')>غير نشط</option>
                </select>
                <x-ui.button type="submit" variant="obsidian">بحث</x-ui.button>
                @if($filtered)<a class="text-brand-cobalt px-2" href="{{ route('library.index',[$course,$section]) }}">مسح الفلاتر</a>@endif
            </form>
        @endif
        <div class="mt-5 border-t border-line divide-y divide-line">
            @forelse($items as $item)
                <article class="flex items-center flex-wrap gap-3 py-5">
                    <span class="bg-surface text-sm rounded-control px-3 py-2">{{ $item->position }}</span>
                    <div class="min-w-0 flex-1 basis-44">
                        <h3 class="font-medium text-lg break-words">{{ $item->name }}</h3>
                        @if($files)
                            <p class="text-ink-secondary text-sm break-words">{{ $item->category->name }} · {{ $item->lesson ? $item->lesson->unit->name.' / '.$item->lesson->name : ($item->unit?->name ?? 'المقرر كاملًا') }}</p>
                            <p class="text-ink-secondary text-sm">{{ $item->term ? $item->term->academicYear->name.' · '.$item->term->name : 'كل الفصول' }}</p>
                            <p class="text-sm text-ink-secondary break-all"><bdi>{{ $item->original_name }}</bdi> · <bdi dir="ltr">{{ Illuminate\Support\Number::fileSize($item->size,1) }}</bdi></p>
                        @elseif($lessons)
                            <p class="text-ink-secondary text-sm">{{ $item->unit->name }}</p>
                        @endif
                    </div>
                    @if($files)
                        <x-ui.badge :variant="$item->is_free?'cobalt':'neutral'">{{ $item->is_free?'مجاني':'للمشتركين' }}</x-ui.badge>
                    @elseif($section===LibrarySection::Units)
                        <a class="text-brand-cobalt text-sm" href="{{ route('library.index',[$course,'lessons','unit'=>$item->id]) }}">الدروس ({{ $item->lessons_count }})</a>
                        <a class="text-brand-cobalt text-sm" href="{{ route('library.index',[$course,'files','unit'=>$item->id]) }}">ملفات الوحدة</a>
                    @else
                        <a class="text-brand-cobalt text-sm" href="{{ route('library.index',[$course,'files',($lessons?'lesson':'category')=>$item->id]) }}">الملفات ({{ $item->files_count }})</a>
                    @endif
                    <x-ui.badge :variant="$item->is_active?'success':'neutral'">{{ $item->is_active?'نشط':'غير نشط' }}</x-ui.badge>
                    <div class="flex gap-2 items-center">
                        @if($files)
                            <x-ui.button size="sm" variant="neutral" :href="route('library.download',[$course,$item->id])"><x-icon name="download"/> تنزيل</x-ui.button>
                        @endif
                        <x-ui.button size="sm" variant="neutral" :href="route('library.edit',[$course,$section,$item->id])"><x-icon name="edit"/> تعديل</x-ui.button>
                        <button type="button" class="ds-focus cursor-pointer p-2 rounded-control text-danger hover:bg-danger-soft" aria-label="حذف {{ $item->name }}"
                                data-delete="{{ route('library.destroy',[$course,$section,$item->id]) }}" data-name="{{ $item->name }}"><x-icon name="trash"/></button>
                    </div>
                </article>
            @empty
                <div class="py-12 text-center">
                    <div class="mx-auto size-14 grid place-items-center rounded-full bg-brand-cobalt-soft text-brand-cobalt mb-4"><x-icon :name="$section->value"/></div>
                    @if($needsCategory || $needsUnit)
                        <p class="mb-4">{{ $needsCategory?'أضف تصنيفًا للمقرر قبل رفع الملفات.':'أضف وحدة للمقرر قبل إنشاء الدروس.' }}</p>
                        <x-ui.button variant="cobalt" :href="route('library.create',[$course,$needsCategory?'categories':'units'])">{{ $needsCategory?'إضافة تصنيف':'إضافة وحدة' }}</x-ui.button>
                    @elseif($filtered)
                        <p>لا توجد نتائج مطابقة للبحث.</p>
                    @else
                        <p>لم تتم إضافة أي {{ $section->singular() }} بعد.</p>
                    @endif
                </div>
            @endforelse
        </div>
        <x-pages :items="$items"/>
    </section>
    <x-confirm-delete/>
</x-platform>

