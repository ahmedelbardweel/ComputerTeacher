<div class="divide-y divide-line">
    @forelse($files as $file)
        @php($allowed = $file->downloadableWith($access))
        <article @unless(request()->routeIs('teacher.downloads')) id="file-{{ $file->id }}" @endunless class="scroll-mt-20 py-3 flex flex-wrap gap-3 items-center">
            <span class="size-10 grid place-items-center rounded-control border border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi text-xs font-semibold">
                {{ Str::upper(pathinfo($file->original_name,PATHINFO_EXTENSION)) }}
            </span>
            <div class="flex-1 basis-44 min-w-0">
                <h3 class="font-medium break-words">{{ $file->name }}</h3>
                <div class="text-ink-secondary text-sm flex items-center flex-wrap gap-x-2 mt-1">
                    @if($recent)
                        <a class="text-brand-cobalt hover:underline" href="{{ route('teacher.course',['course'=>$file->course_id,'unit'=>$file->course_unit_id,'lesson'=>$file->lesson_id,'term'=>$file->term_id]) }}">{{ $file->course->name }}</a>
                    @endif
                    <span>{{ $file->category->name }}</span>
                    <span>·</span>
                    <span class="break-words">{{ $file->lesson ? $file->lesson->unit->name.' / '.$file->lesson->name : ($file->unit?->name ?? 'المقرر كاملًا') }}</span>
                </div>
                <div class="text-xs text-ink-secondary mt-1">
                    <bdi dir="ltr">{{ Illuminate\Support\Number::fileSize($file->size,1) }}</bdi>
                    @if($file->term) · {{ $file->term->academicYear->name }} · {{ $file->term->name }} @endif
                    @if($file->download_count) · مرات التحميل {{ $file->download_count }} @endif
                    @if(isset($file->downloaded_at)) · تاريخ التحميل <bdi>{{ substr($file->downloaded_at,0,16) }}</bdi> @endif
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 ms-auto">
                @include('teacher.favorite-button')
                @if($allowed)
                    <x-ui.badge :variant="$file->is_free?'success':'cobalt'">{{ $file->is_free?'مجاني':'مفعّل' }}</x-ui.badge>
                    @if($file->previewType())
                        <x-ui.button variant="outline" size="sm" :href="route('teacher.preview',[$file->course_id,$file->id])" aria-label="معاينة {{ $file->name }}"><x-icon name="eye"/> معاينة</x-ui.button>
                    @endif
                    <x-ui.button variant="cobalt" size="sm" data-turbo="false" :href="route('teacher.download',[$file->course_id,$file->id])" aria-label="تحميل {{ $file->name }}"><x-icon name="download"/> تحميل</x-ui.button>
                @else
                    <span class="flex items-center gap-2 text-sm text-ink-secondary bg-surface rounded-control py-2 px-3"><x-icon name="lock"/> للمشتركين فقط</span>
                @endif
            </div>
        </article>
    @empty
        <p class="py-10 text-center text-ink-secondary">{{ $recent?'لم تُضف ملفات بعد.':'لا توجد ملفات مطابقة في هذا القسم.' }}</p>
    @endforelse
</div>
