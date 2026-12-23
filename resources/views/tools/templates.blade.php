<x-platform title="قوالب المستندات">
    <div class="flex gap-3 flex-wrap items-center justify-between mb-4">
        <div>
            <h2 class="ds-section-title">مكتبة القوالب</h2>
            <p class="text-sm text-ink-secondary mt-1">اختر نوع المستند لتعديل القوالب وتحديد الباقات التي تشملها.</p>
        </div>
        <x-ui.button :href="route('templates.create',$kind)"><x-icon name="add"/> إضافة قالب</x-ui.button>
    </div>
    <nav class="flex flex-wrap gap-2 mb-4" aria-label="أنواع المستندات">
        @foreach(App\Services\DocumentTemplates::KINDS as $type)
            <x-ui.button :variant="$type===$kind?'saudi':'outline'" size="sm" :href="route('templates.index',['kind'=>$type])">
                <x-icon :name="App\Services\DocumentCatalog::TYPES[$type][1]"/> {{ App\Services\DocumentCatalog::TYPES[$type][0] }}
            </x-ui.button>
        @endforeach
    </nav>
    <div class="flex flex-wrap items-center gap-2 justify-between text-xs mb-4 p-3 border border-line rounded-card bg-canvas">
        <span class="text-ink-secondary">إتاحة الخدمة · <strong class="text-ink">{{ $rule->enabled?App\Services\TeacherServices::AUDIENCES[$rule->audience]:'متوقفة' }}</strong> · {{ $items->where('enabled',true)->count() }} قالب مفعّل</span>
        <a class="text-brand-saudi hover:underline" href="{{ route('services.index') }}#service-{{ $kind }}">إعدادات الخدمة</a>
    </div>
    <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-4">
        @foreach($items as $item)
            <article class="flex flex-col rounded-card bg-canvas border border-line min-w-0 overflow-hidden">
                <div class="relative grid place-items-center min-h-52 bg-surface border-b border-line">
                    <x-ui.badge :variant="$item->enabled?'success':'neutral'" class="absolute top-3 start-3">{{ $item->enabled?'مفعّل':'متوقف' }}</x-ui.badge>
                    @include('tools.template-sample',['sampleDesign'=>App\Services\DocumentTemplates::design($item),'small'=>false])
                </div>
                <div class="p-4 flex flex-col grow gap-2">
                    <div class="flex justify-between gap-2 items-center">
                        <h3 class="font-semibold break-words min-w-0">{{ $item->name }}</h3>
                        <div class="flex gap-1 shrink-0" aria-hidden="true">
                            <span class="size-4 rounded-full border border-line" style="background:{{ $item->accent }}"></span>
                            <span class="size-4 rounded-full border border-line" style="background:{{ $item->decoration }}"></span>
                        </div>
                    </div>
                    <p class="text-xs text-ink-secondary">{{ App\Services\DocumentTemplates::LAYOUTS[$item->layout] }} · {{ App\Services\DocumentTemplates::FONTS[$item->font] }}</p>
                    <p class="text-sm break-words mb-2">{{ $item->audience==='plans'?$plans->only($item->plans)->join('، '):App\Services\DocumentTemplates::AUDIENCES[$item->audience] }}</p>
                    <div class="flex gap-2 mt-auto pt-3 border-t border-line justify-between">
                        <x-ui.button variant="outline" size="sm" :href="route('templates.edit',[$kind,$item->id])"><x-icon name="edit"/> معاينة وتعديل</x-ui.button>
                        <form method="post" data-turbo="false" action="{{ route('templates.toggle',[$kind,$item->id]) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="revision" value="{{ $item->revision }}">
                            <input type="hidden" name="enabled" value="{{ $item->enabled?0:1 }}">
                            <x-ui.button type="submit" size="sm" :variant="$item->enabled?'ghost':'saudi'">{{ $item->enabled?'إيقاف':'تفعيل' }}</x-ui.button>
                        </form>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
</x-platform>
