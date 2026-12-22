<x-platform title="دورة الرخصة المهنية">
    <section class="mb-4 p-5 sm:p-6 rounded-card bg-brand-saudi text-white flex items-center justify-between gap-4 flex-wrap">
        <div class="flex-1 basis-52">
            <h2 class="text-xl font-bold">{{ $admin?'إدارة دروس الدورة':'مسار الرخصة المهنية' }}</h2>
            @if($admin)
                <p class="text-sm text-white/90 mt-1">{{ $lessons->where('published',true)->count() }} درس منشور · {{ $lessons->where('published',false)->count() }} مسودة</p>
            @elseif($lessons->count())
                <div class="flex max-w-md justify-between text-sm mt-3"><span>أكملت {{ $done }} من {{ $lessons->count() }} درسًا</span><bdi>{{ round(100*$done/$lessons->count()) }}%</bdi></div>
                <div class="mt-2 bg-white/20 max-w-md h-2 rounded-control"><div class="bg-white h-2 rounded-control" style="width:{{ 100*$done/$lessons->count() }}%"></div></div>
            @endif
        </div>
        @if($admin)
            <x-ui.button :href="route('license.create')" variant="white"><x-icon name="add"/> إضافة درس</x-ui.button>
        @elseif($next && $next->id!==$current?->id)
            <x-ui.button variant="white" :href="route('tools.license.show',$next->id)">{{ $done?'متابعة الدورة':'بدء الدورة' }} <x-icon name="arrow"/></x-ui.button>
        @elseif(!$next && $lessons->count())
            <x-ui.badge variant="white"><x-icon name="check"/> أكملت الدورة</x-ui.badge>
        @endif
    </section>
    @if($lessons->isEmpty())
        <div class="py-14 px-5 text-center bg-canvas rounded-card border border-line">
            <span class="inline-grid size-12 place-items-center rounded-control bg-brand-saudi-soft text-brand-saudi"><x-icon name="license.index"/></span>
            <h2 class="ds-section-title mt-3">{{ $admin?'لم تُضف دروس بعد':'الدورة قيد الإعداد' }}</h2>
            <p class="text-sm text-ink-secondary mt-2">{{ $admin?'أضف أول درس واحفظه كمسودة أو انشره للمعلمين.':'ستظهر الدروس هنا عندما تنشرها الإدارة.' }}</p>
            @unless($admin)<a class="text-brand-saudi mt-4 inline-block" href="{{ route('tools.home') }}">خدمات المعلم</a>@endunless
        </div>
    @else
        <div class="grid lg:grid-cols-[19rem_minmax(0,1fr)] items-start gap-4">
            <nav aria-label="دروس الدورة" class="bg-canvas border border-line rounded-card p-3 space-y-2">
                @foreach($lessons as $entry)
                    <a href="{{ route($base.'show',$entry->id) }}" @class(['ds-focus flex gap-2 items-center p-3 rounded-control','bg-brand-saudi-soft text-brand-saudi'=>$current?->id===$entry->id,'hover:bg-surface'=>$current?->id!==$entry->id])>
                        <span class="shrink-0 text-xs font-medium">{{ $entry->position }}</span>
                        <span class="grow min-w-0 break-words text-sm font-medium"><small class="text-ink-secondary block">{{ $entry->section }}</small>{{ $entry->title }}</span>
                        @if(!$entry->published)<x-ui.badge variant="neutral">مسودة</x-ui.badge>@endif
                        @if($progress->get($entry->id)?->completed_at)<span class="text-brand-saudi"><x-icon name="check"/></span>@endif
                    </a>
                @endforeach
            </nav>
            <article class="rounded-card border border-line bg-canvas p-5 sm:p-6 min-w-0">
                @if($current)
                    <div class="flex flex-wrap gap-2 items-center justify-between">
                        <h2 class="ds-section-title break-words">{{ $current->title }}</h2>
                        @if($admin)<x-ui.button size="sm" variant="outline" :href="route('license.edit',$current->id)">تعديل الدرس</x-ui.button>@endif
                    </div>
                    <p class="mt-4 whitespace-pre-line leading-8 break-words">{{ $current->content }}</p>
                    <div class="flex flex-wrap items-center gap-2 my-4">
                        @if($current->material_url)<x-ui.button variant="outline" :href="$current->material_url" target="_blank" rel="noopener noreferrer">فتح المادة التعليمية</x-ui.button>@endif
                        @if($current->path)<x-ui.button variant="outline" data-turbo="false" data-turbo-prefetch="false" :href="route($base.'download',$current->id)"><x-icon name="download"/> ملف الدرس</x-ui.button>@endif
                    </div>
                    @php($completed=$progress->get($current->id)?->completed_at)
                    <form method="post" action="{{ route('tools.license.complete',$current->id) }}" data-turbo="false" class="border-t border-line pt-4 space-y-3">
                        @csrf
                        <input type="hidden" name="revision" value="{{ $current->revision }}">
                        @if($current->question!=='')
                            <h3 class="text-sm text-brand-saudi font-semibold">تحقق من فهمك</h3>
                            <p class="font-medium break-words">{{ $current->question }}</p>
                            @foreach($current->choices as $i=>$choice)
                                <label class="flex items-center gap-2 p-3 border border-line rounded-control cursor-pointer has-checked:border-brand-saudi has-checked:bg-brand-saudi-soft text-sm break-all">
                                    <input type="radio" required class="accent-brand-saudi" name="answer" value="{{ $i }}" @disabled($completed||$admin) @checked(($completed||$admin)&&$current->correct===$i)>{{ $choice }}
                                </label>
                            @endforeach
                            @if($completed||$admin)<p class="text-sm text-ink-secondary whitespace-pre-line break-words">{{ $current->explanation }}</p>@endif
                        @endif
                        @unless($admin)
                            @if($completed)
                                <x-ui.badge variant="mint">مكتمل · {{ substr($completed,0,10) }}</x-ui.badge>
                                @if($next)<x-ui.button :href="route('tools.license.show',$next->id)">الدرس التالي <x-icon name="arrow"/></x-ui.button>@endif
                            @else
                                <x-ui.button type="submit">{{ $current->question!==''?'تحقق من الإجابة':'تحديد الدرس كمكتمل' }}</x-ui.button>
                            @endif
                        @endunless
                    </form>
                @else
                    <h2 class="ds-section-title">محتوى الدورة</h2>
                    <p class="text-sm text-ink-secondary mt-2">اختر درسًا من القائمة لعرض محتواه ومرفقاته.</p>
                @endif
            </article>
        </div>
    @endif
</x-platform>
