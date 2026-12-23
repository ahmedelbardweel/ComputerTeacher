<div class="divide-y divide-line">
    @forelse($files as $file)
        @php($allowed = $file->downloadableWith($access))
        <article @unless(request()->routeIs('teacher.downloads')) id="file-{{ $file->id }}" @endunless class="scroll-mt-20 -mx-2 flex flex-wrap items-center gap-3 rounded-control px-2 py-3 transition-colors hover:bg-surface/70">
            <span class="size-10 shrink-0 grid place-items-center rounded-control border border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi text-xs font-bold">
                {{ $file->formatLabel() }}
            </span>
            <div class="flex-1 basis-44 min-w-0">
                <h3 class="font-semibold text-sm text-ink break-words">{{ $file->name }}</h3>
                <div class="text-ink-secondary text-xs flex items-center flex-wrap gap-x-1.5 gap-y-0.5 mt-1">
                    @if($recent)
                        <a class="font-medium text-brand-saudi hover:underline" href="{{ route('teacher.course',['course'=>$file->course_id,'unit'=>$file->course_unit_id,'lesson'=>$file->lesson_id,'term'=>$file->term_id]) }}">{{ $file->course->name }}</a>
                        <span class="text-ink-muted">·</span>
                    @endif
                    @if($file->variant !== 'material')<x-ui.badge variant="mint">{{ App\Models\CourseFile::VARIANTS[$file->variant] }}</x-ui.badge>@endif
                    @if($file->region)<span>{{ $file->region }} · </span>@endif
                    <span>{{ $file->category->name }}</span>
                    <span class="text-ink-muted">·</span>
                    <span class="break-words">{{ $file->lesson ? $file->lesson->unit->name.' / '.$file->lesson->name : ($file->unit?->name ?? 'المقرر كاملًا') }}</span>
                </div>
                <div class="text-[11px] text-ink-muted mt-1">
                    <bdi dir="ltr">{{ $file->external_url ? $file->original_name : Illuminate\Support\Number::fileSize($file->size,1) }}</bdi>
                    @if($file->term) · {{ $file->term->academicYear->name }} · {{ $file->term->name }} @endif
                    @if($file->download_count) · مرات التحميل {{ $file->download_count }} @endif
                    @if(isset($file->downloaded_at)) · تاريخ التحميل <bdi>{{ substr($file->downloaded_at,0,16) }}</bdi> @endif
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 ms-auto">
                @include('teacher.favorite-button')
                @if($allowed)
                    <x-ui.badge :variant="$file->is_free?'success':'mint'">{{ $file->is_free?'مجاني':'مفعّل' }}</x-ui.badge>
                    @if($file->previewType())
                        <x-ui.button variant="outline" size="sm" :href="route('teacher.preview',[$file->course_id,$file->id])" aria-label="معاينة {{ $file->name }}"><x-icon name="eye"/> معاينة</x-ui.button>
                    @endif
                    <x-ui.button variant="saudi" size="sm" data-turbo="false" :href="route('teacher.download',[$file->course_id,$file->id])" aria-label="{{ $file->external_url?'فتح':'تحميل' }} {{ $file->name }}">@if($file->external_url)فتح الرابط ↗@else<x-icon name="download"/> تحميل@endif</x-ui.button>
                @else
                    <span class="inline-flex items-center gap-1.5 rounded-control border border-line bg-surface px-2.5 py-1.5 text-xs font-medium text-ink-secondary"><x-icon name="lock"/> للمشتركين فقط</span>
                @endif
            </div>
        </article>
    @empty
        <div class="py-10 text-center">
            <span class="mx-auto mb-2.5 grid size-11 place-items-center rounded-card border border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi"><x-icon name="files"/></span>
            <p class="text-sm font-medium text-ink-secondary">{{ $recent?'لم تُضف ملفات بعد.':'لا توجد ملفات مطابقة في هذا القسم.' }}</p>
        </div>
    @endforelse
</div>
