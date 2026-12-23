@use('App\LibrarySection')
@php
    $files = $section === LibrarySection::Files;
    $lessons = $section === LibrarySection::Lessons;
    $editing = $item->exists;
    $title = $editing ? 'تعديل '.$section->singular() : ($files ? 'رفع ملفات' : 'إضافة '.$section->singular());
    $back = route('library.index',[$course,$section]);
@endphp
<x-platform :title="$title">
    <a href="{{ $back }}" class="inline-flex items-center gap-2 text-brand-cobalt mb-5">
        <span class="rotate-180"><x-icon name="arrow"/></span>
        {{ $course->name }} · {{ $section->title() }}
    </a>
    @if(($files && $categories->isEmpty()) || ($lessons && $units->isEmpty()))
        <section class="rounded-card bg-white border border-line p-7">
            <p class="mb-4">{{ $files?'أضف تصنيفًا لهذا المقرر أولًا.':'أضف وحدة لهذا المقرر أولًا.' }}</p>
            <x-ui.button variant="cobalt" :href="route('library.create',[$course,$files?'categories':'units'])">{{ $files?'إضافة تصنيف':'إضافة وحدة' }}</x-ui.button>
        </section>
    @else
        <form method="post" enctype="multipart/form-data" class="max-w-4xl grid sm:grid-cols-2 gap-5 p-6 sm:p-8 bg-white border border-line rounded-card"
              action="{{ $editing ? route('library.update',[$course,$section,$item->id]) : route('library.store',[$course,$section]) }}">
            @csrf
            @if($editing) @method('PUT') @endif
            <div class="sm:col-span-2 pb-4 border-b border-line">
                <h2 class="ds-section-title">{{ $course->name }}</h2>
                <p class="text-sm text-ink-secondary mt-1">{{ $course->grade->stage->name }} · {{ $course->grade->name }}</p>
            </div>
            @if($files)
                <div class="sm:col-span-2 rounded-nav border border-dashed border-brand-cobalt-border bg-brand-cobalt-soft p-5">
                    @if($editing)
                        <p class="mb-3 break-all">الملف الحالي
                            <a class="text-brand-cobalt underline" data-turbo="false" href="{{ route('library.download',[$course,$item->id]) }}"><bdi>{{ $item->original_name }}</bdi></a>
                        </p>
                    @endif
                    <label class="flex items-center gap-2 font-medium mb-3" for="uploads">
                        <x-icon name="upload"/> {{ $editing?'استبدال الملف (اختياري)':'اختر الملفات من جهازك' }}
                    </label>
                    <input id="uploads" name="uploads[]" type="file" @if(!$editing) multiple @endif
                           accept=".{{ str_replace(',',',.',App\Http\Requests\LibraryRequest::EXTENSIONS) }}"
                           class="ds-focus w-full text-sm file:bg-white file:text-brand-cobalt file:font-medium file:rounded-control file:py-2 file:px-4 file:me-3 file:cursor-pointer">
                    <p class="text-sm text-ink-secondary mt-3">
                        {{ $editing?'اترك الحقل فارغًا للاحتفاظ بالملف الحالي.':'حتى 10 ملفات في المرة الواحدة.' }}
                        الحد الأقصى 50 ميجابايت لكل ملف.
                    </p>
                    <p class="text-xs text-ink-secondary">الصيغ المدعومة: PDF وWord وPowerPoint وExcel وصور JPG وPNG وWebP وفيديو MP4 وWebM وملفات ZIP.</p>
                    <div class="mt-4 border-t border-line pt-4">
                        <x-ui.input type="url" name="external_url" dir="ltr" label="أو رابط خارجي آمن" placeholder="https://…" maxlength="2000" :value="old('external_url',$item->external_url)" hint="اكتب عنوانًا للمورد مع الرابط. عند التعديل، يحل الرابط محل الملف السابق. امسح الرابط عند رفع بديل."/>
                    </div>
                </div>
                <div>
                    <x-ui.input name="resource_group" label="اسم المجموعة (اختياري)" :value="old('resource_group',$item->resource_group)" maxlength="150" list="group-names" placeholder="مثال، اختبار الوحدة الأولى" hint="استخدم الاسم نفسه لجمع الصيغ والأسئلة والإجابات داخل نفس القسم والدرس والفصل والمنطقة."/>
                    <datalist id="group-names">@foreach($groupNames as $group)<option value="{{ $group }}"></option>@endforeach</datalist>
                </div>
                <label class="text-xs font-medium text-ink-secondary">نوع النسخة
                    <select name="variant" class="ds-focus mt-1 block w-full h-9 border border-line bg-canvas rounded-control px-3 text-sm">
                        @foreach(App\Models\CourseFile::VARIANTS as $key=>$text)
                            <option value="{{ $key }}" @selected(old('variant',$item->variant)===$key)>{{ $text }}</option>
                        @endforeach
                    </select>
                </label>
                <div>
                    <x-ui.input name="region" list="library-regions" label="المنطقة التعليمية (اختياري)" maxlength="100" :value="old('region',$item->region)" placeholder="كل المناطق" hint="اتركه فارغًا للنسخة العامة، أو اكتب المنطقة كما تظهر في حساب المعلم."/>
                    <datalist id="library-regions">@foreach($regionNames as $region)<option value="{{ $region }}"></option>@endforeach</datalist>
                </div>
                <label class="flex items-start gap-2 p-3 rounded-control border border-line text-sm">
                    <input type="checkbox" name="is_public" value="1" @checked(old('is_public',$item->is_public)) class="mt-1 accent-brand-saudi">
                    <span>نشر في مكتبة الطلاب
                        <small class="mt-1 block text-ink-secondary leading-5">يتاح للجميع دون حساب. اختر «مجاني» في الإتاحة. راجع كل نسخة، خصوصًا الإجابات.</small>
                    </span>
                </label>
            @endif
            <div class="sm:col-span-2">
                <x-ui.input
                    :label="$files?'عنوان الملف':'الاسم'"
                    name="name"
                    :value="old('name',$item->name)"
                    maxlength="150"
                    :required="!$files || $editing"
                    :placeholder="match($section) {
                        LibrarySection::Categories => 'مثال: عروض البوربوينت أو أوراق العمل',
                        LibrarySection::Units => 'مثال: الوحدة الأولى: أساسيات الحاسب',
                        LibrarySection::Lessons => 'مثال: الدرس الأول: مكونات الحاسب',
                        LibrarySection::Files => 'مثال: عرض تقديمي — الدرس الأول',
                    }"
                    :hint="match($section) {
                        LibrarySection::Categories => 'اسم تصنيف يجمع الملفات المتشابهة ليسهل على المعلم تصفيتها.',
                        LibrarySection::Units => 'عنوان الوحدة كما ورد في كتاب المقرر.',
                        LibrarySection::Lessons => 'عنوان الدرس بوضوح ليسهل البحث عنه والوصول لملفاته.',
                        LibrarySection::Files => $editing ? 'العنوان الظاهر للمعلم بدل اسم الملف الأصلي.' : 'اتركه فارغًا لاستخدام اسم كل ملف تلقائيًا، أو اكتب عنوانًا مشتركًا.',
                    }"
                />
            </div>
            @if($lessons)
                <div class="sm:col-span-2">
                    <label class="text-xs font-medium text-ink-secondary">الوحدة
                        <select name="course_unit_id" class="ds-focus mt-1 block w-full h-9 border border-line bg-canvas rounded-control px-3 text-sm focus:border-brand-saudi" required>
                            <option value="">اختر الوحدة</option>
                            @foreach($units as $unit)
                                <option value="{{ $unit->id }}" @selected(old('course_unit_id',$item->course_unit_id ?? request()->integer('unit'))==$unit->id)>{{ $unit->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <p class="mt-1 text-xs text-ink-muted">اختر الوحدة التي يندرج تحتها هذا الدرس في فهرس المقرر.</p>
                </div>
            @endif
            @if($files)
                @php
                    $lessonId = $editing ? $item->lesson_id : request()->integer('lesson');
                    $unitId = $editing ? $item->course_unit_id : request()->integer('unit');
                    $location = old('location', $lessonId ? 'lesson:'.$lessonId : ($unitId ? 'unit:'.$unitId : ''));
                @endphp
                <div>
                    <label class="text-xs font-medium text-ink-secondary">تصنيف المحتوى
                        <select name="content_category_id" class="ds-focus mt-1 block w-full h-9 border border-line bg-canvas rounded-control px-3 text-sm focus:border-brand-saudi" required>
                            <option value="">اختر التصنيف</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('content_category_id',$item->content_category_id ?? request()->integer('category'))==$category->id)>{{ $category->name }}{{ $category->is_active?'':' · غير نشط' }}</option>
                            @endforeach
                        </select>
                    </label>
                    <p class="mt-1 text-xs text-ink-muted">يحدد نوع الملف (مثل: عرض، تحضير، ورقة عمل، اختبار).</p>
                </div>
                <div>
                    <label class="text-xs font-medium text-ink-secondary">مكان الملف
                        <select name="location" class="ds-focus mt-1 block w-full h-9 border border-line bg-canvas rounded-control px-3 text-sm focus:border-brand-saudi">
                            <option value="">المقرر كاملًا</option>
                            @foreach($units as $unit)
                                <optgroup label="{{ $unit->name }}">
                                    <option value="unit:{{ $unit->id }}" @selected($location==='unit:'.$unit->id)>{{ $unit->name }} كاملة</option>
                                    @foreach($unit->lessons as $lesson)
                                        <option value="lesson:{{ $lesson->id }}" @selected($location==='lesson:'.$lesson->id)>{{ $unit->name }} · {{ $lesson->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </label>
                    <p class="mt-1 text-xs text-ink-muted">اختر درسًا محددًا، أو وحدة كاملة، أو اتركه عامًا للمقرر.</p>
                </div>
                <div>
                    <label class="text-xs font-medium text-ink-secondary">الفصل الدراسي
                        <select name="term_id" class="ds-focus mt-1 block w-full h-9 border border-line bg-canvas rounded-control px-3 text-sm focus:border-brand-saudi">
                            <option value="">كل فصول المقرر</option>
                            @foreach($terms as $term)
                                <option value="{{ $term->id }}" @selected(old('term_id',$item->term_id ?? request()->integer('term'))==$term->id)>{{ $term->academicYear->name }} · {{ $term->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <p class="mt-1 text-xs text-ink-muted">تحديد فصل يحصر ظهور الملف للمشتركين في ذلك الفصل فقط.</p>
                </div>
                <div>
                    <label class="text-xs font-medium text-ink-secondary">الإتاحة
                        <select name="is_free" class="ds-focus mt-1 block w-full h-9 border border-line bg-canvas rounded-control px-3 text-sm focus:border-brand-saudi">
                            <option value="0">للمشتركين</option>
                            <option value="1" @selected(old('is_free',$item->is_free))>مجاني</option>
                        </select>
                    </label>
                    <p class="mt-1 text-xs text-ink-muted">الملف المجاني متاح للتحميل لجميع المعلمين كعينة للتجربة.</p>
                </div>
            @endif
            <x-ui.input type="number" min="1" max="9999" label="ترتيب العرض" name="position" :value="old('position',$item->position)" placeholder="مثال: 1" hint="رقم أصغر يعني ظهور العنصر أولًا في القائمة." required/>
            <div>
                <label class="text-xs font-medium text-ink-secondary">الحالة
                    <select name="is_active" class="ds-focus mt-1 block w-full h-9 border border-line bg-canvas rounded-control px-3 text-sm focus:border-brand-saudi">
                        <option value="1">نشط</option>
                        <option value="0" @selected(!old('is_active',$item->is_active??true))>غير نشط</option>
                    </select>
                </label>
                <p class="mt-1 text-xs text-ink-muted">إيقاف الحالة يخفي العنصر عن المعلمين مؤقتًا دون حذفه.</p>
            </div>
            <div class="sm:col-span-2 flex gap-3 border-t border-line pt-5">
                <x-ui.button type="submit" variant="cobalt">{{ $editing?'حفظ التعديلات':($files?'حفظ الموارد':'حفظ') }}</x-ui.button>
                <x-ui.button :href="$back" variant="neutral">إلغاء</x-ui.button>
            </div>
        </form>
    @endif
</x-platform>
