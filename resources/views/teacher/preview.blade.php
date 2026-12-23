<x-platform title="معاينة الملف">
    <section class="rounded-card border border-line bg-canvas p-4">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div class="min-w-0 grow basis-48">
                <a class="text-xs text-brand-saudi hover:underline" href="{{ route('teacher.course',['course'=>$file->course_id,'lesson'=>$file->lesson_id,'unit'=>$file->course_unit_id,'term'=>$file->term_id]) }}">{{ $file->course->name }}</a>
                <h2 class="ds-section-title break-words">{{ $file->name }}</h2>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @include('teacher.favorite-button')
                <x-ui.button variant="outline" size="sm" :href="route('teacher.inline',[$file->course_id,$file])" target="_blank" rel="noopener">فتح في تبويب</x-ui.button>
                <x-ui.button size="sm" data-turbo="false" :href="route('teacher.download',[$file->course_id,$file])"><x-icon name="download"/> تحميل</x-ui.button>
            </div>
        </div>
        <div class="bg-surface border border-line rounded-control overflow-hidden">
            @if($file->previewType()==='application/pdf')
                <iframe class="w-full h-[72vh] min-h-80" title="{{ $file->name }}" src="{{ route('teacher.inline',[$file->course_id,$file]) }}"></iframe>
            @elseif(str_starts_with((string) $file->previewType(), 'video/'))
                <video class="block w-full max-h-[75vh] bg-black mx-auto" controls playsinline preload="metadata" src="{{ route('teacher.inline',[$file->course_id,$file]) }}"></video>
            @else
                <img class="block max-w-full max-h-[78vh] object-contain mx-auto" src="{{ route('teacher.inline',[$file->course_id,$file]) }}" alt="{{ $file->name }}">
            @endif
        </div>
    </section>
</x-platform>
