@php([$title,$icon,$hint,$singular]=App\Services\DocumentCatalog::TYPES[$kind])
@php($canCreate=$kind!=='exam'||isset(request()->attributes->get('teacherServices')['questions']))
<x-platform :title="$title">
    <div class="flex flex-wrap gap-2 items-center justify-between mb-4">
        <div class="grow">
            <a class="text-xs text-brand-saudi hover:underline" href="{{ route('tools.home') }}">خدمات المعلم</a>
            <p class="mt-1 text-sm text-ink-secondary">{{ $hint }}</p>
        </div>
        @if($canCreate)
        @if($kind==='exam')<x-ui.button variant="outline" :href="route('tools.questions')">بنك الأسئلة</x-ui.button>@endif
        <x-ui.button :href="route('tools.create',$kind)"><x-icon name="add"/> إنشاء {{ $singular }}</x-ui.button>
        @else
            <p class="text-xs text-ink-secondary">يتطلب إنشاء اختبار جديد إتاحة بنك الأسئلة.</p>
        @endif
    </div>
    <section class="bg-canvas rounded-card border border-line px-4 sm:px-5">
        <form class="flex items-center gap-2 border-b border-line py-4">
            <div class="max-w-md grow"><x-ui.input name="q" type="search" :value="request('q')" placeholder="ابحث بالعنوان" aria-label="بحث بالعنوان" maxlength="150"/></div>
            <x-ui.button type="submit" variant="outline">بحث</x-ui.button>
            @if(request('q'))<a class="text-sm text-brand-saudi" href="{{ route('tools.list',$kind) }}">مسح</a>@endif
        </form>
        <div class="divide-y divide-line">
            @forelse($documents as $doc)
                <div class="flex flex-wrap gap-3 items-center py-4">
                    <span class="text-brand-saudi"><x-icon :name="$icon"/></span>
                    <div class="flex-1 basis-44 min-w-0">
                        <a class="font-medium break-words hover:underline" href="{{ route('tools.show',[$kind,$doc->id]) }}">{{ $doc->title }}</a>
                        <p class="text-xs text-ink-secondary mt-1">آخر تعديل <bdi>{{ substr($doc->updated_at,0,16) }}</bdi> · {{ json_decode($doc->data,true)['design']['name'] ?? App\Services\DocumentCatalog::TEMPLATES[$doc->template] }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button variant="outline" size="sm" :href="route('tools.show',[$kind,$doc->id])">{{ isset(request()->attributes->get('teacherServices')['print'])?'معاينة وطباعة':'معاينة' }}</x-ui.button>
                        <x-ui.button variant="outline" size="sm" :href="route('tools.edit',[$kind,$doc->id])"><x-icon name="edit"/> تعديل</x-ui.button>
                        <form action="{{ route('tools.delete',[$kind,$doc->id]) }}" method="post" data-turbo="false" onsubmit="return confirm('حذف هذا المستند ومرفقاته نهائيًا؟')">
                            @csrf @method('DELETE')
                            <x-ui.button type="submit" variant="ghost" size="sm" class="text-danger" aria-label="حذف {{ $doc->title }}"><x-icon name="trash"/></x-ui.button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="text-center text-ink-secondary py-12">
                    <span class="inline-flex p-3 rounded-control bg-brand-saudi-soft text-brand-saudi"><x-icon :name="$icon"/></span>
                    <p class="my-3">{{ request('q')?'لا توجد نتائج مطابقة.':'لم تحفظ أي مستند هنا بعد.' }}</p>
                    @unless(request('q') || !$canCreate)<x-ui.button variant="outline" :href="route('tools.create',$kind)">إنشاء {{ $singular }}</x-ui.button>@endunless
                </div>
            @endforelse
        </div>
        @if($documents->hasPages())<div class="pb-4"><x-pages :items="$documents"/></div>@endif
    </section>
</x-platform>
