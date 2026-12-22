<x-platform title="معاينة المستند">
    <div class="flex flex-wrap items-center gap-2 mb-3">
        <a class="ds-focus text-brand-saudi text-sm hover:underline me-auto" href="{{ route('tools.list',$kind) }}">{{ App\Services\DocumentCatalog::TYPES[$kind][0] }}</a>
        <x-ui.button size="sm" variant="outline" :href="route('tools.edit',[$kind,$doc->id])"><x-icon name="edit"/> تعديل</x-ui.button>
        @if($kind==='exam')
            <x-ui.button size="sm" variant="outline" :href="route('tools.show',[$kind,$doc->id,'answers'=>(int)!$answerKey])">{{ $answerKey?'ورقة الطالب':'نموذج الإجابة' }}</x-ui.button>
        @endif
        @isset(request()->attributes->get('teacherServices')['print'])
        <x-ui.button size="sm" variant="outline" onclick="document.getElementById('document-preview').contentWindow.print()"><x-icon name="print"/> طباعة</x-ui.button>
        <x-ui.button size="sm" data-turbo="false" data-turbo-prefetch="false" :href="route('tools.pdf',[$kind,$doc->id,'answers'=>(int)$answerKey])"><x-icon name="download"/> تنزيل PDF</x-ui.button>
        @endisset
    </div>
    @if($answerKey)<p class="bg-warning-soft text-warning p-3 mb-3 rounded-control text-sm">تعرض الآن نسخة المعلم مع الإجابات.</p>@endif
    @if($evidence->isNotEmpty())
        <section class="mb-3 p-4 bg-canvas border border-line rounded-card">
            <h2 class="ds-section-title">الشواهد الخاصة</h2>
            <div class="flex flex-wrap gap-3 mt-3">
                @foreach($evidence as $file)
                    <a class="inline-flex items-center gap-2 text-xs text-brand-saudi hover:underline break-all" data-turbo="false" data-turbo-prefetch="false" href="{{ route('tools.evidence',[$kind,$doc->id,$file->id]) }}"><x-icon name="attachment"/>{{ $file->name }}</a>
                @endforeach
            </div>
        </section>
    @endif
    <iframe title="{{ $doc->title }}" id="document-preview" class="bg-surface w-full h-[76vh] min-h-96 rounded-card border border-line" srcdoc="{{ view('tools.paper',compact('doc','kind','fields','values','data','evidence','accent','answerKey'))->render() }}"></iframe>
</x-platform>
