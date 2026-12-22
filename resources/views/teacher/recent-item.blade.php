@php
    $locked = $entry->course_file_id && !$entry->is_free && !App\Models\CourseFile::hasCourseAccess($access,$entry->course_id,$entry->file_term_id);
    $target = match (true) {
        $locked => route('teacher.course',['course'=>$entry->course_id,'file'=>$entry->course_file_id]).'#file-'.$entry->course_file_id,
        (bool) $entry->course_file_id => route('teacher.preview',[$entry->course_id,$entry->course_file_id]),
        default => route('teacher.course',array_filter(['course'=>$entry->course_id,'unit'=>$entry->course_unit_id,'lesson'=>$entry->lesson_id,'term'=>$entry->term_id])),
    };
    $kind = $entry->file ? 'ملف' : ($entry->lesson ? 'درس' : ($entry->unit ? 'وحدة' : 'مقرر'));
@endphp
<a href="{{ $target }}" class="ds-focus flex flex-wrap items-center gap-3 py-3 rounded-control hover:bg-surface">
    <span class="grid size-10 shrink-0 place-items-center rounded-nav bg-brand-saudi-soft text-brand-saudi"><x-icon name="teacher.history"/></span>
    <div class="min-w-0 flex-1 basis-40">
        <p class="font-medium text-sm break-words">{{ $entry->file ?? $entry->lesson ?? $entry->unit ?? $entry->course }}</p>
        <p class="text-xs text-ink-secondary mt-1 break-words">{{ $kind }} @if($kind!=='مقرر') · {{ $entry->course }} @endif · <bdi>{{ substr($entry->viewed_at,0,16) }}</bdi></p>
    </div>
    <span class="text-xs text-brand-saudi font-semibold inline-flex gap-1 items-center">{{ $locked?'يتطلب اشتراكًا':'متابعة' }} <x-icon name="arrow"/></span>
</a>
