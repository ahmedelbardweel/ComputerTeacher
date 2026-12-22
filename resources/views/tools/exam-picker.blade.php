@php($selected=(array)old('questions',array_column($doc->data['questions']??[],'id')))
<section data-exam-picker class="rounded-card p-4 sm:p-5 bg-canvas border border-line">
    <div class="flex flex-wrap items-center gap-3 mb-3">
        <h2 class="ds-section-title">اختيار الأسئلة</h2>
        <span data-score class="text-xs font-medium text-brand-saudi" aria-live="polite"></span>
        @isset(request()->attributes->get('teacherServices')['questions'])
        <a href="{{ route('tools.questions') }}" class="ms-auto text-brand-saudi hover:underline text-xs" target="_blank" rel="noopener">فتح بنك الأسئلة</a>
        @endisset
    </div>
    @if($questions->isNotEmpty())
        <p class="mb-3 text-xs text-ink-secondary">اختر حتى 80 سؤالًا. تُحفظ صيغة السؤال وإجابته وقت إنشاء الاختبار. يمكنك ترتيب الأسئلة بالأسهم.</p>
        <input type="search" data-question-filter class="ds-focus h-9 w-full rounded-control border border-line text-sm px-3 mb-2" placeholder="تصفية بالمادة أو نص السؤال" aria-label="تصفية الأسئلة">
        <div class="divide-y divide-line max-h-96 overflow-y-auto">
            @foreach($questions as $question)
                <div data-option class="py-3 flex gap-2 items-center text-sm">
                    <label class="min-w-0 grow flex items-start gap-3 cursor-pointer">
                        <input name="questions[]" type="checkbox" value="{{ $question->id }}" data-points="{{ $question->points }}" class="size-4 mt-1 shrink-0 accent-brand-saudi" @checked(in_array($question->id,$selected))>
                        <span class="break-words min-w-0">{{ $question->prompt }}<small class="text-ink-secondary block">{{ $question->subject }} · {{ $question->points }} درجة</small></span>
                    </label>
                    <x-ui.button variant="outline" size="sm" data-shift="up" aria-label="تحريك السؤال للأعلى">↑</x-ui.button>
                    <x-ui.button variant="outline" size="sm" data-shift="down" aria-label="تحريك السؤال للأسفل">↓</x-ui.button>
                </div>
            @endforeach
        </div>
    @else
        <a class="text-sm text-brand-saudi hover:underline" href="{{ route('tools.questions') }}">أضف سؤالك الأول إلى البنك قبل إنشاء الاختبار.</a>
    @endif
</section>
