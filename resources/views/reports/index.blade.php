<x-platform title="التقارير والإحصائيات">
    @php
        $from = $filters['from'];
        $to = $filters['to'];
        $mode = $filters['mode'];
        $metric = $filters['metric'];
        $money = static fn($amount) => number_format($amount / 100, 2);
        $payments = $gateways->sum('payments');
        $billingUrl = route('billing.index',['mode'=>$mode,'status'=>'paid']);
    @endphp
    <div class="space-y-4">
        <div class="flex flex-wrap gap-3 items-center justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="ds-section-title">ملخص الأداء</h2>
                    <x-ui.badge :variant="$mode==='test'?'warning':'mint'">{{ $mode==='test'?'مدفوعات واشتراكات تجريبية':'مدفوعات واشتراكات فعلية' }}</x-ui.badge>
                </div>
                <p class="mt-1 text-xs text-ink-secondary">من <bdi>{{ $from }}</bdi> إلى <bdi>{{ $to }}</bdi> · توقيت المنصة <bdi>{{ config('app.timezone') }}</bdi></p>
            </div>
            <div class="flex gap-2 flex-wrap print:hidden">
                @foreach([7,30,90] as $days)
                    @php
                        $start = today()->subDays($days-1)->toDateString();
                    @endphp
                    <x-ui.button size="sm" :variant="$from===$start && $to===today()->toDateString()?'mint':'outline'" :href="route('reports.index',['from'=>$start,'to'=>today()->toDateString(),'mode'=>$mode,'metric'=>$metric])">آخر {{ $days }} {{ $days===7?'أيام':'يومًا' }}</x-ui.button>
                @endforeach
                <x-ui.button size="sm" data-turbo="false" data-turbo-prefetch="false" :href="route('reports.excel',$filters)"><x-icon name="download"/> تصدير Excel</x-ui.button>
                <x-ui.button size="sm" variant="outline" onclick="window.print()"><x-icon name="print"/> طباعة</x-ui.button>
            </div>
        </div>
        <form action="{{ route('reports.index') }}" method="get" class="grid grid-cols-2 md:flex md:flex-wrap items-end gap-3 p-4 bg-canvas border border-line rounded-card print:hidden">
            <input type="hidden" name="metric" value="{{ $metric }}">
            <div class="min-w-0 grow"><x-ui.input type="date" label="من تاريخ" name="from" dir="ltr" required :max="today()->toDateString()" :value="$from"/></div>
            <div class="min-w-0 grow"><x-ui.input type="date" label="إلى تاريخ" name="to" dir="ltr" required :max="today()->toDateString()" :value="$to"/></div>
            <label class="grow text-xs font-medium text-ink-secondary">وضع الدفع
                <select name="mode" class="block mt-1 w-full ds-focus rounded-control border border-line bg-canvas text-ink h-9 text-sm px-3">
                    <option value="live" @selected($mode==='live')>فعلي</option>
                    <option value="test" @selected($mode==='test')>تجريبي</option>
                </select>
            </label>
            <x-ui.button type="submit">عرض التقرير</x-ui.button>
        </form>

        @include('reports.trend')

        <div class="grid gap-4 lg:grid-cols-2">
            @foreach([
                ['المعلمون','users.index',route('users.index',['role'=>'teacher']), 'حسابات المعلمين',$accounts->total,[
                    'حسابات مفعّلة'=>$accounts->active,'حسابات موقوفة'=>$accounts->total-$accounts->active,
                    'بريد موثّق'=>$accounts->email_verified,'جوال موثّق'=>$accounts->phone_verified,
                ]],
                ['الاشتراكات','plans.index',$billingUrl,'اشتراكات نشطة',$subscriptions->active,[
                    'معلمون باشتراك نشط'=>$subscriptions->subscribers,'تنتهي خلال 7 أيام'=>$subscriptions->ending,
                    'اشتراكات موقوفة'=>$subscriptions->suspended,'اشتراكات منتهية'=>$subscriptions->expired,
                ]],
            ] as [$title,$icon,$url,$label,$value,$rows])
                <section class="min-w-0 p-4 sm:p-5 rounded-card border border-line bg-canvas break-inside-avoid">
                    <div class="flex justify-between items-center gap-2">
                        <h2 class="ds-section-title flex gap-2 items-center"><span class="text-brand-saudi"><x-icon :name="$icon"/></span>{{ $title }} اليوم</h2>
                        <a class="ds-focus text-xs text-brand-saudi font-medium hover:underline print:hidden" href="{{ $url }}">{{ $icon==='users.index'?'عرض المعلمين':'عرض الفواتير' }}</a>
                    </div>
                    <p class="flex flex-wrap items-baseline gap-2 mt-3 text-xs text-ink-secondary"><strong class="text-2xl text-brand-saudi">{{ number_format($value) }}</strong>{{ $label }}</p>
                    <dl class="grid grid-cols-2 gap-3 border-t border-line mt-3 pt-3">
                        @foreach($rows as $name=>$count)
                            <div><dt class="text-xs text-ink-secondary">{{ $name }}</dt><dd class="text-base font-semibold">{{ number_format($count) }}</dd></div>
                        @endforeach
                    </dl>
                    <p class="mt-3 text-xs text-ink-secondary leading-6">
                        @if($icon==='users.index')
                            سجّل <strong class="text-ink">{{ number_format($logins) }}</strong> من المعلمين دخولهم خلال الفترة المحددة.
                        @else
                            يشمل العدد النشط الاشتراكات التي تنتهي خلال سبعة أيام.
                        @endif
                    </p>
                </section>
            @endforeach
        </div>

        <section class="bg-canvas border border-line rounded-card p-4 sm:p-5 break-inside-avoid">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="ds-section-title">الإيرادات خلال الفترة</h2>
                <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-ink-secondary">
                    <span>فواتير مدفوعة <strong class="text-ink">{{ number_format($payments) }}</strong></span>
                    <span>متوسط الفاتورة <strong class="text-ink"><bdi>{{ $money($payments ? $totals['revenue']/$payments : 0) }}</bdi> ر.س</strong></span>
                </div>
            </div>
            <div class="grid lg:grid-cols-2 gap-5 mt-4">
                @foreach(['gateways'=>'حسب بوابة الدفع','plans'=>'أعلى خمس باقات إيرادًا'] as $group=>$title)
                    <div class="min-w-0">
                        <h3 class="font-medium text-sm pb-2 text-ink-secondary border-b border-line">{{ $title }}</h3>
                        <div class="divide-y divide-line">
                            @forelse($group==='gateways'?App\Services\PaymentGateways::LABELS:$plans as $key=>$item)
                                @php
                                    $row = $group==='gateways'?$gateways->get($key):$item;
                                    $name = $group==='gateways'?$item:$row->plan_name;
                                @endphp
                                <div class="flex items-center justify-between gap-2 py-3 text-sm">
                                    <div class="min-w-0">
                                        <p class="break-words font-medium">{{ $name }}</p>
                                        <p class="text-xs text-ink-secondary mt-1">عدد الفواتير {{ number_format($row->payments??0) }}</p>
                                    </div>
                                    <strong class="whitespace-nowrap font-semibold"><bdi>{{ $money($row->amount??0) }}</bdi> ر.س</strong>
                                </div>
                            @empty
                                <p class="py-6 text-sm text-ink-secondary">لا توجد مبيعات للباقات خلال هذه الفترة.</p>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="text-xs text-ink-secondary mt-2 leading-6">تُحتسب الإيرادات والاشتراكات الجديدة بتاريخ الدفع. تُستبعد الفواتير المستردة والملغاة وغير المدفوعة.</p>
        </section>

        <div class="grid lg:grid-cols-2 gap-4">
            @include('reports.ranking',['files'=>$rankings['previews'],'title'=>'الملفات الأكثر مشاهدة','icon'=>'eye'])
            @include('reports.ranking',['files'=>$rankings['downloads'],'title'=>'الملفات الأكثر تحميلًا','icon'=>'download'])
        </div>
        @include('reports.commercial')
        <p class="text-xs text-ink-secondary leading-6">تُحتسب كل معاينة من صفحة الملف وكل طلب تحميل مسموح به. تشمل الأرقام القديمة آخر مشاهدة محفوظة لكل معلم وملف، وعمليات التحميل المتبقية في السجلات السابقة.</p>
    </div>
</x-platform>
