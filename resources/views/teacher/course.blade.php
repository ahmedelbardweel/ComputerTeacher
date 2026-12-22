<x-platform title="محتوى المقرر">
    @php
        $base = ['course'=>$course] + request()->only(['term','category','q','available']);
        $selectedTitle = request()->filled('file') ? 'الملف المحدد' : ($lesson?->name ?? $unit?->name ?? 'جميع الملفات');
        $termGrants = $access->get($course->id);
    @endphp
    <div class="flex gap-3 items-center mb-5 flex-wrap text-sm">
        <a class="text-brand-cobalt" href="{{ route('teacher.courses') }}">المقررات</a>
        <span>/</span><a href="{{ route('teacher.course',$course) }}" class="text-brand-cobalt break-words">{{ $course->name }}</a>
        @if($unit)
            <span>/</span><a class="text-brand-cobalt" href="{{ route('teacher.course',$base+['unit'=>$unit->id]) }}">{{ $unit->name }}</a>
        @endif
        @if($lesson)<span>/</span><span>{{ $lesson->name }}</span>@endif
    </div>
    <section class="bg-brand-cobalt text-white p-6 sm:p-8 rounded-card flex gap-5 items-center flex-wrap justify-between mb-5">
        <div class="min-w-0">
            <p class="text-blue-50 text-sm break-words">{{ $course->grade->stage->name }} · {{ $course->grade->name }}</p>
            <h2 class="text-2xl font-semibold mt-1 break-words">{{ $course->name }}</h2>
        </div>
        <div class="flex gap-5 sm:gap-8 text-center">
            @foreach([['الوحدات',$course->units_count],['الدروس',$course->lessons_count],['الملفات',$course->files_count]] as [$label,$count])
                <div><b class="block text-2xl font-semibold">{{ $count }}</b><span class="text-sm text-blue-50">{{ $label }}</span></div>
            @endforeach
        </div>
    </section>
    <div class="grid lg:grid-cols-[17rem_minmax(0,1fr)] gap-5 items-start">
        <aside class="bg-white border border-line rounded-card p-5 min-w-0">
            <h2 class="ds-section-title mb-4">الوحدات والدروس</h2>
            <a href="{{ route('teacher.course',$base) }}" @class(['flex items-center gap-2 rounded-control p-3','bg-brand-cobalt-soft text-brand-cobalt font-medium'=>!$unit])>
                <x-icon name="files"/> جميع الملفات
            </a>
            @forelse($units as $chapter)
                <details class="mt-2 border-t border-line pt-2" @if($unit?->id===$chapter->id || (!$unit && $loop->first)) open @endif>
                    <summary class="cursor-pointer font-medium p-2 break-words">{{ $chapter->name }}</summary>
                    <div class="grid gap-1 ps-2 text-sm">
                        <a href="{{ route('teacher.course',$base+['unit'=>$chapter->id]) }}"
                           @class(['p-2 rounded-control','bg-brand-cobalt-soft text-brand-cobalt font-medium'=>$unit?->id===$chapter->id && !$lesson,'text-ink-secondary hover:bg-surface'=>$unit?->id!==$chapter->id || $lesson])>
                           جميع ملفات الوحدة
                        </a>
                        @foreach($chapter->lessons as $entry)
                            <a href="{{ route('teacher.course',$base+['unit'=>$chapter->id,'lesson'=>$entry->id]) }}"
                                @class(['rounded-control p-2 flex gap-2 items-start','bg-brand-cobalt-soft text-brand-cobalt font-medium'=>$lesson?->id===$entry->id,'text-ink-secondary hover:bg-surface'=>$lesson?->id!==$entry->id])>
                                <span class="shrink-0"><x-icon name="lessons"/></span><span class="break-words min-w-0">{{ $entry->name }}</span>
                            </a>
                        @endforeach
                    </div>
                </details>
            @empty
                <p class="text-sm text-ink-secondary mt-3">لا توجد وحدات منشورة بعد.</p>
            @endforelse
        </aside>
        <section class="bg-white border border-line rounded-card min-w-0 p-5 sm:p-6">
            <h2 class="ds-section-title break-words">{{ $selectedTitle }} ({{ $files->total() }})</h2>
            <form method="get" action="{{ route('teacher.course',$course) }}" class="flex items-center flex-wrap gap-3 py-5 border-b border-line">
                @if($unit)<input name="unit" type="hidden" value="{{ $unit->id }}">@endif
                @if($lesson)<input name="lesson" type="hidden" value="{{ $lesson->id }}">@endif
                <input class="ds-focus h-11 px-4 bg-surface rounded-control min-w-0 w-full" type="search" name="q" value="{{ request('q') }}" maxlength="150" placeholder="ابحث باسم الملف أو الدرس" aria-label="البحث في الملفات">
                <select class="ds-focus h-11 bg-surface rounded-control px-2 max-w-full sm:max-w-48" name="category" aria-label="تصنيف المحتوى">
                    <option value="">كل التصنيفات</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected(request('category')==$category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @if($course->terms->isNotEmpty())
                    <select class="ds-focus h-11 bg-surface rounded-control px-2 max-w-full sm:max-w-56" name="term" aria-label="الفصل الدراسي">
                        <option value="">كل الفصول</option>
                        @foreach($course->terms as $term)
                            <option value="{{ $term->id }}" @selected(request('term')==$term->id)>{{ $term->academicYear->name }} · {{ $term->name }}{{ $termGrants?->contains($term->id)?' · مفعّل':'' }}</option>
                        @endforeach
                    </select>
                @endif
                <label class="flex items-center gap-2 text-sm cursor-pointer">
                    <input type="checkbox" class="size-4 accent-brand-cobalt" name="available" value="1" @checked(request()->boolean('available'))> المتاح للتحميل
                </label>
                <x-ui.button variant="obsidian" type="submit">بحث</x-ui.button>
                @if(request()->anyFilled(['q','category','term','available','file']))
                    <a href="{{ route('teacher.course',['course'=>$course]+request()->only('unit','lesson')) }}" class="text-brand-cobalt">مسح الفلاتر</a>
                @endif
            </form>
            @include('teacher.files',['recent'=>false])
            <x-pages :items="$files"/>
            @if($files->contains(fn($file)=>!$file->downloadableWith($access)))
                <p class="bg-surface text-ink-secondary text-sm rounded-control p-4 mt-3">لتحميل الملفات المقفلة، اختر باقة تشمل المقرر والفصل المطلوب أو تواصل مع الإدارة. <a class="text-brand-cobalt font-medium" href="{{ route('teacher.plans') }}">استعراض الباقات</a></p>
            @endif
        </section>
    </div>
</x-platform>
