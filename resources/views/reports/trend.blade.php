@php
    $points = $trend['points'];
    $peak = max(array_column($points,'value'));
    $format = static fn($value) => $metric==='revenue' ? $money($value).' ر.س' : number_format($value);
@endphp
<nav aria-label="اختر مؤشر الرسم البياني" class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-3">
    @foreach($metrics as $key=>[$label,$icon])
        <a href="{{ route('reports.index',['metric'=>$key]+$filters) }}" @if($metric===$key) aria-current="true" @endif
            @class(['ds-focus p-4 rounded-card border transition-colors min-w-0','col-span-2 md:col-span-1'=>$loop->first,
                'bg-brand-saudi-soft border-brand-saudi text-brand-saudi-deep'=>$metric===$key,
                'bg-canvas border-line hover:border-brand-saudi-border'=>$metric!==$key])>
            <div class="flex items-center gap-2 justify-between text-xs font-medium">
                {{ $label }} <span class="text-brand-saudi"><x-icon :name="$icon"/></span>
            </div>
            <strong class="mt-2 block text-xl font-bold tabular-nums break-words">
                @if($key==='revenue')
                    <bdi>{{ $money($totals[$key]) }}</bdi> <span class="text-xs font-medium">ر.س</span>
                @else
                    {{ number_format($totals[$key]) }}
                @endif
            </strong>
        </a>
    @endforeach
</nav>
<section class="bg-canvas rounded-card border border-line p-4 sm:p-5 break-inside-avoid">
    <div class="flex justify-between gap-2 flex-wrap items-center">
        <h2 class="ds-section-title flex items-center gap-2">{{ $metrics[$metric][0] }} <x-ui.badge variant="neutral">{{ $trend['interval'] }}</x-ui.badge></h2>
        <span class="text-xs text-ink-secondary print:hidden">اختر بطاقة لتغيير الرسم البياني</span>
    </div>
    @if($peak)
        <div class="flex gap-3 items-stretch text-xs text-ink-secondary pt-5" dir="ltr">
            <div class="flex flex-col justify-between text-end tabular-nums">
                <span>{{ $metric==='revenue'?$money($peak):number_format($peak) }}</span>
                <span>0</span>
            </div>
            <div class="relative grow flex gap-0.5 sm:gap-1.5 h-44 border-y border-line">
                @foreach([25,50,75] as $position)
                    <div class="absolute w-full border-t border-dashed border-line" style="top:{{ $position }}%"></div>
                @endforeach
                @foreach($points as $point)
                    @php($period = $point['from']=== $point['to'] ? $point['from'] : $point['from'].' – '.$point['to'])
                    <div class="group flex flex-1 justify-center items-end h-full min-w-0 ds-focus cursor-default" tabindex="0" role="img" aria-label="{{ $period }} · {{ $format($point['value']) }}">
                        @if($point['value'])
                            <div class="w-full max-w-14 bg-brand-saudi-accent group-hover:bg-brand-saudi-deep group-focus:bg-brand-saudi-deep rounded-t-[3px] min-h-1 relative print:[print-color-adjust:exact]" style="height:{{ $point['value']*100/$peak }}%"></div>
                        @endif
                        <div dir="rtl" class="absolute z-10 top-1 left-1/2 -translate-x-1/2 pointer-events-none hidden group-hover:block group-focus:block rounded-control border border-brand-saudi-deep bg-brand-saudi-deep text-white px-3 py-2 text-center whitespace-nowrap">
                            <bdi>{{ $period }}</bdi>
                            <strong class="block mt-1">{{ $format($point['value']) }}</strong>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        <div dir="ltr" class="mt-2 flex justify-between text-xs text-ink-secondary">
            <span>{{ $from }}</span>
            @if($from!==$to)<span>{{ $to }}</span>@endif
        </div>
        <details class="mt-3 border-t border-line pt-3 text-xs">
            <summary class="text-brand-saudi cursor-pointer font-medium">عرض الأرقام بالتفصيل</summary>
            <dl class="grid sm:grid-cols-2 gap-x-6 mt-2">
                @foreach($points as $point)
                    <div class="flex flex-wrap justify-between py-2 gap-2 border-b border-line">
                        <dt><bdi>{{ $point['from'] }}@if($point['to']!==$point['from']) – {{ $point['to'] }}@endif</bdi></dt>
                        <dd class="font-semibold">{{ $format($point['value']) }}</dd>
                    </div>
                @endforeach
            </dl>
        </details>
    @else
        <p class="text-center text-sm text-ink-secondary py-10">لا توجد بيانات لهذا المؤشر خلال الفترة المحددة.</p>
    @endif
</section>
