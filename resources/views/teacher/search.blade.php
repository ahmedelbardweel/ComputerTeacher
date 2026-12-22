<x-platform title="البحث الشامل">
    @include('teacher.search-box')
    <nav class="flex flex-wrap items-center gap-2 mb-4" aria-label="نوع النتائج">
        @foreach(['all'=>'الكل']+$labels as $key=>$label)
            <x-ui.button size="sm" :variant="$type===$key?'saudi':'outline'" :href="route('teacher.search',['q'=>request('q'),'type'=>$key])">{{ $label }}</x-ui.button>
        @endforeach
    </nav>
    <div class="space-y-4">
        @if(!request()->filled('q') || !collect($groups)->contains(fn($group)=>$group->total()>0))
            <section class="text-center bg-canvas rounded-card border border-line px-4 py-14">
                <span class="inline-flex text-brand-saudi p-3 bg-brand-saudi-soft rounded-nav mb-3"><x-icon name="teacher.search"/></span>
                <h2 class="ds-section-title">{{ request()->filled('q')?'لا توجد نتائج مطابقة':'ما الذي تبحث عنه؟' }}</h2>
                <p class="text-sm text-ink-secondary mt-2">{{ request()->filled('q')?'جرّب عبارة أقصر أو اختر الكل لعرض جميع الأنواع.':'اكتب اسم مقرر أو وحدة أو درس أو تصنيف أو ملف.' }}</p>
            </section>
        @endif
        @foreach($groups as $key=>$results)
            @continue(!$results->total())
            <section class="rounded-card border border-line bg-canvas px-4 sm:px-5 py-3">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-line">
                    <h2 class="ds-section-title">{{ $labels[$key] }} <x-ui.badge variant="mint">{{ $results->total() }}</x-ui.badge></h2>
                    @if($type==='all' && $results->hasMorePages())
                        <a class="text-sm text-brand-saudi" href="{{ route('teacher.search',['q'=>request('q'),'type'=>$key]) }}">عرض الكل</a>
                    @endif
                </div>
                @if($key==='files')
                    @include('teacher.files',['files'=>$results,'recent'=>true])
                @else
                    <div class="divide-y divide-line">
                        @foreach($results as $result)
                            @php
                                $params = match($key){
                                    'courses'=>['course'=>$result->id],
                                    'units'=>['course'=>$result->course_id,'unit'=>$result->id],
                                    'lessons'=>['course'=>$result->course_id,'lesson'=>$result->id],
                                    'categories'=>['course'=>$result->course_id,'category'=>$result->id],
                                };
                            @endphp
                            <a href="{{ route('teacher.course',$params) }}" class="ds-focus flex items-center gap-3 py-3 hover:bg-surface">
                                <span class="text-brand-saudi"><x-icon :name="$key"/></span>
                                <div class="min-w-0 grow text-sm">
                                    <div class="font-medium break-words">{{ $result->name }}</div>
                                    <p class="text-xs text-ink-secondary mt-1 break-words">
                                        {{ $key==='courses'?$result->grade->stage->name.' · '.$result->grade->name:$result->course->name }}
                                        @if($key==='lessons') · {{ $result->unit->name }} @endif
                                    </p>
                                </div>
                                <x-icon name="arrow"/>
                            </a>
                        @endforeach
                    </div>
                @endif
                @if($type!=='all')<x-pages :items="$results"/>@endif
            </section>
        @endforeach
    </div>
</x-platform>
