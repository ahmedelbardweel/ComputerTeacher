@php
    $single = $courses->count() === 1;
@endphp
<div @class(['grid gap-3','md:grid-cols-2'=>!$single,'xl:grid-cols-3'=>$courses->count()>2])>
    @forelse($courses as $course)
        @php
            $term = request()->integer('term');
            $grants = $access->get($course->id);
            $enabled = $grants && (!$term || $grants->contains($term));
        @endphp
        <article @class(['bg-canvas rounded-card border border-line p-4 min-w-0 flex flex-col gap-3','md:flex-row md:items-center md:gap-5'=>$single])>
            <div class="flex items-start gap-3 min-w-0 grow">
                <span class="size-10 shrink-0 grid place-items-center rounded-nav border border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi"><x-icon name="courses"/></span>
                <div class="min-w-0">
                    <h3 class="text-base font-semibold break-words">{{ $course->name }}</h3>
                    <p class="text-ink-secondary text-xs mt-0.5 break-words">{{ $course->grade->stage->name }} · {{ $course->grade->name }}</p>
                    @if($enabled)<x-ui.badge variant="success" class="mt-1.5">مفعّل</x-ui.badge>@endif
                    @if($course->pinned)<x-ui.badge variant="mint" class="mt-1.5"><x-icon name="pin"/> مثبّت</x-ui.badge>@endif
                </div>
            </div>
            <div @class(['grid grid-cols-3 border-y border-line py-2.5 text-center mt-auto','md:border-y-0 md:border-x md:w-56 md:shrink-0 md:my-auto md:py-0'=>$single])>
                @foreach([['الوحدات',$course->units_count],['الدروس',$course->lessons_count],['الملفات',$course->files_count]] as [$label,$count])
                    <div><strong class="text-base font-semibold">{{ $count }}</strong><span class="block text-xs text-ink-secondary">{{ $label }}</span></div>
                @endforeach
            </div>
            <x-ui.button variant="outline" size="sm" class="shrink-0" :href="route('teacher.course',['course'=>$course,'term'=>$term?:null])">فتح المقرر <x-icon name="arrow"/></x-ui.button>
        </article>
    @empty
        <div class="col-span-full rounded-card bg-white border border-line p-10 text-center text-ink-secondary">
            {{ request()->anyFilled(['q','stage','term','activated'])?'لم نجد مقررًا يطابق خيارات البحث.':'ستظهر المقررات هنا عند إتاحتها من الإدارة.' }}
        </div>
    @endforelse
</div>
