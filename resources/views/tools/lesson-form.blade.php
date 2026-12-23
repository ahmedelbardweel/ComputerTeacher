<x-platform :title="$row?'تعديل الدرس':'إضافة درس'">
    <form method="post" enctype="multipart/form-data" data-turbo="false" class="max-w-3xl mx-auto space-y-4" action="{{ $row?route('license.update',$row->id):route('license.store') }}">
        @csrf
        @if($row) @method('PUT') @endif
        <section class="bg-canvas p-5 rounded-card border border-line space-y-4">
            <h2 class="ds-section-title">محتوى الدرس</h2>
            <div class="grid grid-cols-[minmax(0,1fr)_7rem] gap-3">
                <x-ui.input label="المحور" name="section" required maxlength="100" :value="old('section',$row?->section)" placeholder="مثال: المعيار الأول — أساسيات الحاسب" hint="اسم المحور أو المجال الذي يندرج تحته الدرس."/>
                <x-ui.input label="الترتيب" type="number" name="position" required min="1" max="9999" :value="old('position',$row?->position??1)" placeholder="1" hint="رقم ظهور الدرس."/>
            </div>
            <x-ui.input name="title" label="عنوان الدرس" required maxlength="150" :value="old('title',$row?->title)" placeholder="مثال: البوابات المنطقية والنظام الثنائي" hint="عنوان واضح ومباشر لموضوع الدرس."/>
            <label class="block text-xs text-ink-secondary">شرح الدرس
                <textarea name="content" placeholder="اكتب شرح الدرس بالتفصيل مع الأمثلة والنقاط الأساسية..." class="ds-focus block p-3 w-full mt-1 text-sm text-ink rounded-control border border-line placeholder:text-ink-muted" required rows="8" maxlength="15000">{{ old('content',$row?->content) }}</textarea>
            </label>
            <x-ui.input type="url" name="material_url" label="رابط فيديو أو مادة تعليمية (اختياري)" dir="ltr" placeholder="https://www.youtube.com/watch?v=..." hint="رابط فيديو شرح أو مرجع إضافي يُفتح للمعلم." maxlength="1000" :value="old('material_url',$row?->material_url)"/>
            <label class="block text-xs text-ink-secondary">ملف الدرس (PDF حتى 20 ميجابايت)
                <input type="file" name="material" accept=".pdf" class="block mt-2 w-full file:rounded-control file:bg-brand-saudi-soft file:text-brand-saudi file:px-3 file:py-2 file:me-2">
            </label>
            @if($row?->path)<label class="text-sm break-all"><input type="checkbox" name="remove" value="1"> إزالة {{ $row->filename }}</label>@endif
        </section>
        <section class="bg-canvas p-5 rounded-card border border-line space-y-3">
            <h2 class="ds-section-title">سؤال التحقق (اختياري)</h2>
            <p class="text-xs text-ink-secondary leading-6">عند إضافة سؤال يلزم اختيار الإجابة الصحيحة لإكمال الدرس. تغيير السؤال أو خياراته يعيد تعيين تقدّم هذا الدرس فقط.</p>
            <x-ui.input name="question" label="السؤال" maxlength="600" :value="old('question',$row?->question)" placeholder="مثال: ما ناتج البوابة المنطقية AND عند إدخال 1 و 0؟" hint="سؤال سريع للتحقق من استيعاب المعلم للدرس."/>
            @foreach([0,1,2,3] as $i)
                <div class="flex items-center gap-2">
                    <input type="radio" name="correct" class="accent-brand-saudi" aria-label="الإجابة الصحيحة {{ $i+1 }}" value="{{ $i }}" @checked((string)old('correct',$row?->correct??0)===(string)$i)>
                    <x-ui.input name="choices[]" :placeholder="'اكتب نص الخيار '.($i+1)" :aria-label="'الخيار '.($i+1)" maxlength="250" :value="old('choices.'.$i,$row->choices[$i]??'')"/>
                </div>
            @endforeach
            <x-ui.input name="explanation" label="تفسير الإجابة بعد النجاح" maxlength="1200" :value="old('explanation',$row?->explanation)" placeholder="مثال: بوابة AND تعطي 1 فقط عندما تكون جميع المدخلات 1." hint="يظهر التفسير للمعلم فور اختيار الإجابة الصحيحة."/>
        </section>
        <div class="flex flex-wrap gap-2">
            <x-ui.button type="submit" name="published" value="1">حفظ ونشر</x-ui.button>
            <x-ui.button type="submit" variant="outline" name="published" value="0">حفظ كمسودة</x-ui.button>
            <x-ui.button variant="ghost" :href="route('license.index')">إلغاء</x-ui.button>
        </div>
    </form>
</x-platform>
