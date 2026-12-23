<x-platform title="بنك الأسئلة">
    <div class="flex gap-2 flex-wrap items-center mb-4">
        <a class="text-brand-saudi text-sm me-auto" href="{{ route('tools.home') }}">خدمات المعلم</a>
        @isset(request()->attributes->get('teacherServices')['exam'])
        <x-ui.button variant="outline" :href="route('tools.list','exam')">اختباراتي</x-ui.button>
        <x-ui.button :href="route('tools.create','exam')"><x-icon name="add"/> إنشاء اختبار</x-ui.button>
        @endisset
    </div>
    <div class="grid lg:grid-cols-[22rem_minmax(0,1fr)] gap-4 items-start">
        <form data-question-form data-turbo="false" action="{{ $editing?route('tools.questions.update',$editing->id):route('tools.questions.store') }}" method="post" class="space-y-3 bg-canvas border border-line rounded-card p-4">
            @csrf
            @if($editing) @method('PUT') @endif
            <h2 class="ds-section-title">{{ $editing?'تعديل سؤال':'إضافة سؤال' }}</h2>
            <x-ui.input label="المادة أو الموضوع" name="subject" required maxlength="100" :value="old('subject',$editing?->subject)" placeholder="مثال: تقنية رقمية 1 — الوحدة الأولى" hint="لتصنيف السؤال والوصول إليه بسهولة عند إنشاء الاختبار."/>
            <div class="grid grid-cols-[2fr_1fr] gap-2">
                <label class="text-xs text-ink-secondary">نوع السؤال
                    <select name="kind" class="ds-focus w-full mt-1 rounded-control bg-canvas h-9 border border-line px-2 text-sm">
                        @foreach(App\Services\DocumentCatalog::QUESTION_TYPES as $key=>$label)
                            <option value="{{ $key }}" @selected(old('kind',$editing?->kind)===$key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <x-ui.input type="number" name="points" label="الدرجة" min="1" max="100" required :value="old('points',$editing?->points??1)" placeholder="1"/>
            </div>
            <label class="text-xs text-ink-secondary block">نص السؤال
                <textarea name="prompt" required maxlength="1200" rows="3" placeholder="اكتب نص السؤال بوضوح كما سيظهر للطالب في ورقة الاختبار..." class="ds-focus w-full mt-1 rounded-control border border-line text-sm p-2 placeholder:text-ink-muted">{{ old('prompt',$editing?->prompt) }}</textarea>
            </label>
            <fieldset data-kind="choice" class="space-y-2">
                <legend class="text-xs text-ink-secondary">اكتب خيارين إلى أربعة وحدّد الإجابة الصحيحة.</legend>
                @foreach(['أ','ب','ج','د'] as $i=>$letter)
                    <div class="flex items-center gap-2">
                        <input name="correct" type="radio" class="accent-brand-saudi size-4 shrink-0" value="{{ $i }}" aria-label="الإجابة {{ $letter }}" @checked((string)old('correct',$editing?array_search($editing->answer,$editing->choices,true):'')===(string)$i)>
                        <x-ui.input name="choices[]" maxlength="250" :placeholder="'اكتب نص الخيار '.$letter" :aria-label="'الخيار '.$letter" :value="old('choices.'.$i,$editing->choices[$i]??'')"/>
                    </div>
                @endforeach
            </fieldset>
            <fieldset data-kind="boolean">
                <legend class="text-xs text-ink-secondary mb-2">الإجابة الصحيحة</legend>
                @foreach(['صح','خطأ'] as $option)
                    <label class="me-4 text-sm"><input class="accent-brand-saudi" name="truth" type="radio" value="{{ $option }}" @checked(old('truth',$editing?->answer)===$option)> {{ $option }}</label>
                @endforeach
            </fieldset>
            <fieldset data-kind="written">
                <label class="text-xs text-ink-secondary">الإجابة النموذجية
                    <textarea name="answer" maxlength="2000" rows="3" placeholder="اكتب الإجابة النموذجية المختصرة لتظهر في نموذج الإجابة..." class="ds-focus w-full mt-1 rounded-control border border-line text-sm p-2 placeholder:text-ink-muted">{{ old('answer',$editing?->kind==='written'?$editing->answer:'') }}</textarea>
                </label>
            </fieldset>
            <div class="flex flex-wrap gap-2">
                <x-ui.button type="submit">حفظ السؤال</x-ui.button>
                @if($editing)<x-ui.button variant="outline" :href="route('tools.questions')">إلغاء</x-ui.button>@endif
            </div>
        </form>
        <section class="bg-canvas border border-line rounded-card p-4 min-w-0">
            <form action="{{ route('tools.questions') }}" class="flex flex-wrap gap-2 items-center pb-4 border-b border-line">
                <div class="grow basis-40"><x-ui.input type="search" name="q" aria-label="البحث في الأسئلة" placeholder="ابحث بالمادة أو نص السؤال" maxlength="120" :value="request('q')"/></div>
                <select name="type" aria-label="نوع السؤال" class="ds-focus rounded-control bg-canvas h-9 border border-line px-2 text-sm">
                    <option value="">كل الأنواع</option>
                    @foreach(App\Services\DocumentCatalog::QUESTION_TYPES as $key=>$label)<option value="{{ $key }}" @selected(request('type')===$key)>{{ $label }}</option>@endforeach
                </select>
                <x-ui.button variant="outline" type="submit">بحث</x-ui.button>
            </form>
            <div class="divide-y divide-line">
                @forelse($questions as $q)
                    <article class="py-4">
                        <div class="flex items-center gap-2 flex-wrap text-xs text-ink-secondary">
                            <x-ui.badge variant="mint">{{ App\Services\DocumentCatalog::QUESTION_TYPES[$q->kind] }}</x-ui.badge>
                            <span class="break-all">{{ $q->subject }} · {{ $q->points }} درجة</span>
                            <a class="ms-auto text-brand-saudi hover:underline" href="{{ route('tools.questions.edit',$q->id) }}">تعديل</a>
                            <form data-turbo="false" action="{{ route('tools.questions.delete',$q->id) }}" method="post" onsubmit="return confirm('حذف السؤال من البنك؟ ستحتفظ الاختبارات السابقة بنسختها.')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-danger cursor-pointer">حذف</button>
                            </form>
                        </div>
                        <p class="text-sm font-medium mt-2 break-words">{{ $q->prompt }}</p>
                        <details class="text-sm text-ink-secondary mt-2">
                            <summary class="text-brand-saudi text-xs cursor-pointer">عرض الإجابة</summary>
                            @foreach(json_decode($q->choices,true) as $choice)<p class="break-words mt-1">{{ $choice }}</p>@endforeach
                            <p class="font-medium text-brand-saudi break-words mt-2">الإجابة · {{ $q->answer }}</p>
                        </details>
                    </article>
                @empty
                    <p class="text-sm text-center py-14 text-ink-secondary">{{ request()->anyFilled(['q','type'])?'لا توجد أسئلة مطابقة.':'ابدأ بإضافة سؤال لتستخدمه في اختباراتك.' }}</p>
                @endforelse
            </div>
            <x-pages :items="$questions"/>
        </section>
    </div>
</x-platform>
