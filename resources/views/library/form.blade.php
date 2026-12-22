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
                            <a class="text-brand-cobalt underline" href="{{ route('library.download',[$course,$item->id]) }}"><bdi>{{ $item->original_name }}</bdi></a>
                        </p>
                    @endif
                    <label class="flex items-center gap-2 font-medium mb-3" for="uploads">
                        <x-icon name="upload"/> {{ $editing?'استبدال الملف (اختياري)':'اختر الملفات من جهازك' }}
                    </label>
                    <input id="uploads" name="uploads[]" type="file" @if(!$editing) multiple required @endif
                           accept=".{{ str_replace(',',',.',App\Http\Requests\LibraryRequest::EXTENSIONS) }}"
                           class="ds-focus w-full text-sm file:bg-white file:text-brand-cobalt file:font-medium file:rounded-control file:py-2 file:px-4 file:me-3 file:cursor-pointer">
                    <p class="text-sm text-ink-secondary mt-3">
                        {{ $editing?'اترك الحقل فارغًا للاحتفاظ بالملف الحالي.':'حتى 10 ملفات في المرة الواحدة.' }}
                        الحد الأقصى 50 ميجابايت لكل ملف.
                    </p>
                    <p class="text-sm text-ink-secondary">PDF وWord وPowerPoint وExcel وصور JPG وPNG وWebP.</p>
                </div>
            @endif
            <div class="sm:col-span-2">
                <x-ui.input :label="$files?'عنوان الملف':'الاسم'" name="name" :value="old('name',$item->name)" maxlength="150"
                            :required="!$files || $editing" :hint="$files && !$editing?'اتركه فارغًا لاستخدام اسم كل ملف، أو اكتب عنوانًا مشتركًا للملفات المختارة.':null"/>
            </div>
            @if($lessons)
                <label class="text-sm sm:col-span-2">الوحدة
                    <select name="course_unit_id" class="ds-focus mt-2 block w-full h-11 bg-surface-subtle rounded-control px-3" required>
                        <option value="">اختر الوحدة</option>
                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}" @selected(old('course_unit_id',$item->course_unit_id ?? request()->integer('unit'))==$unit->id)>{{ $unit->name }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            @if($files)
                @php
                    $lessonId = $editing ? $item->lesson_id : request()->integer('lesson');
                    $unitId = $editing ? $item->course_unit_id : request()->integer('unit');
                    $location = old('location', $lessonId ? 'lesson:'.$lessonId : ($unitId ? 'unit:'.$unitId : ''));
                @endphp
                <label class="text-sm">تصنيف المحتوى
                    <select name="content_category_id" class="ds-focus mt-2 block w-full h-11 bg-surface-subtle rounded-control px-3" required>
                        <option value="">اختر التصنيف</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('content_category_id',$item->content_category_id ?? request()->integer('category'))==$category->id)>{{ $category->name }}{{ $category->is_active?'':' · غير نشط' }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm">مكان الملف
                    <select name="location" class="ds-focus mt-2 block w-full h-11 bg-surface-subtle rounded-control px-3">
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
                <label class="text-sm">الفصل الدراسي
                    <select name="term_id" class="ds-focus mt-2 block w-full h-11 bg-surface-subtle rounded-control px-3">
                        <option value="">كل فصول المقرر</option>
                        @foreach($terms as $term)
                            <option value="{{ $term->id }}" @selected(old('term_id',$item->term_id ?? request()->integer('term'))==$term->id)>{{ $term->academicYear->name }} · {{ $term->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm">الإتاحة
                    <select name="is_free" class="ds-focus mt-2 block w-full h-11 bg-surface-subtle rounded-control px-3">
                        <option value="0">للمشتركين</option>
                        <option value="1" @selected(old('is_free',$item->is_free))>مجاني</option>
                    </select>
                </label>
            @endif
            <x-ui.input type="number" min="1" max="9999" label="ترتيب العرض" name="position" :value="old('position',$item->position)" required/>
            <label class="text-xs font-medium text-ink-secondary">الحالة
                <select name="is_active" class="ds-focus mt-1.5 block w-full h-11 bg-surface-subtle rounded-control px-3 text-sm">
                    <option value="1">نشط</option>
                    <option value="0" @selected(!old('is_active',$item->is_active??true))>غير نشط</option>
                </select>
            </label>
            <div class="sm:col-span-2 flex gap-3 border-t border-line pt-5">
                <x-ui.button type="submit" variant="cobalt">{{ $editing?'حفظ التعديلات':($files?'رفع الملفات':'حفظ') }}</x-ui.button>
                <x-ui.button :href="$back" variant="neutral">إلغاء</x-ui.button>
            </div>
        </form>
    @endif
</x-platform>
