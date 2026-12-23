<div class="grid {{ $gridClass ?? 'grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4' }}">
    @forelse($courses as $course)
        @php
            $term = request()->integer('term');
            $grants = $access->get($course->id);
            $enabled = $grants && (!$term || $grants->contains($term));
        @endphp
        <article class="flex flex-col overflow-hidden rounded-card border border-line bg-canvas transition-all hover:border-line-strong min-w-0">
            <div class="flex flex-1 flex-col gap-3.5 p-4">
                {{-- Top Row: Icon + Status Badges --}}
                <div class="flex items-start justify-between gap-2">
                    <span class="size-10 shrink-0 grid place-items-center rounded-nav border border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi">
                        <x-icon name="courses"/>
                    </span>
                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                        @if($enabled)
                            <x-ui.badge variant="saudi">مفعّل</x-ui.badge>
                        @else
                            <x-ui.badge variant="mint">معاينة متاحة</x-ui.badge>
                        @endif
                        @if($course->pinned)
                            <x-ui.badge variant="neutral"><x-icon name="pin"/> مثبّت</x-ui.badge>
                        @endif
                    </div>
                </div>

                {{-- Course Title & Stage/Grade --}}
                <div class="min-w-0">
                    <h3 class="text-base font-bold text-ink break-words">{{ $course->name }}</h3>
                    <p class="mt-0.5 text-xs text-ink-secondary break-words">{{ $course->grade->stage->name }} · {{ $course->grade->name }}</p>
                </div>

                {{-- Stats Box --}}
                <div class="mt-auto grid grid-cols-3 divide-x divide-line rtl:divide-x-reverse rounded-control border border-line bg-surface py-2.5 text-center">
                    @foreach([['الوحدات',$course->units_count],['الدروس',$course->lessons_count],['الملفات',$course->files_count]] as [$label,$count])
                        <div class="px-1">
                            <strong class="block text-base font-bold text-ink tabular-nums">{{ $count }}</strong>
                            <span class="block text-[11px] text-ink-muted">{{ $label }}</span>
                        </div>
                    @endforeach
                </div>

                {{-- Action Button --}}
                <x-ui.button :variant="$enabled ? 'saudi' : 'outline'" size="sm" full :href="route('teacher.course',['course'=>$course,'term'=>$term?:null])">
                    فتح المقرر <x-icon name="arrow"/>
                </x-ui.button>
            </div>
        </article>
    @empty
        <div class="col-span-full rounded-card bg-surface border border-dashed border-line-strong p-8 text-center text-sm text-ink-secondary">
            {{ request()->anyFilled(['q','stage','term','activated'])?'لم نجد مقررًا يطابق خيارات البحث.':'ستظهر المقررات هنا عند إتاحتها من الإدارة.' }}
        </div>
    @endforelse
</div>
