<x-platform :title="$teacher ? 'اشتراكاتي وفواتيري':'الاشتراكات والفواتير'">
    @include('billing.notice')
    @can('view-finance')
        <div class="flex flex-wrap gap-2 mb-4">
            <x-ui.button variant="outline" :href="route('refunds.index')">طلبات الاسترداد</x-ui.button>
            @can('manage-billing')
                <x-ui.button variant="outline" :href="route('marketing.index')">العروض وإعدادات الفواتير</x-ui.button>
                <x-ui.button variant="outline" :href="route('invoice-mail.index')">بريد الفواتير</x-ui.button>
            @endcan
        </div>
    @endcan
    <div class="grid sm:grid-cols-3 gap-4 mb-6">
        @foreach(['الاشتراكات النشطة'=>$active,'بانتظار الدفع'=>$pending,'إجمالي المدفوعات'=>number_format($total/100,2).' ر.س'] as $label=>$value)
            <div class="bg-white rounded-card p-5 border border-line">
                <p class="text-sm text-ink-secondary">{{ $label }}</p>
                <strong class="block mt-2 text-2xl">{{ $value }}</strong>
            </div>
        @endforeach
    </div>
    <section class="rounded-card bg-white p-5 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <h2 class="ds-section-title">سجل الفواتير</h2>
            <x-ui.button :href="route($teacher?'teacher.plans':'plans.index')" variant="outline">{{ $teacher?'استعراض الباقات':'الباقات والأسعار' }}</x-ui.button>
        </div>
        <form method="get" class="flex flex-wrap items-center gap-3 mb-5">
            <div class="flex-1 min-w-44">
                <x-ui.input name="q" maxlength="100" :value="request('q')" aria-label="بحث في الفواتير" :placeholder="$teacher?'رقم الفاتورة أو الباقة':'رقم الفاتورة أو المعلم أو الباقة'"/>
            </div>
            <select name="mode" aria-label="وضع الدفع" class="ds-focus border border-line bg-white h-11 px-3 rounded-control text-sm">
                <option value="live" @selected($mode==='live')>فواتير فعلية</option>
                <option value="test" @selected($mode==='test')>فواتير تجريبية</option>
            </select>
            <select name="status" aria-label="حالة الفاتورة" class="ds-focus border border-line bg-white h-11 px-3 rounded-control text-sm">
                <option value="">جميع الحالات</option>
                @foreach(App\Models\Invoice::STATUSES as $key=>$label)
                    <option value="{{ $key }}" @selected(request('status')===$key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="gateway" aria-label="بوابة الدفع" class="ds-focus border border-line bg-white h-11 px-3 rounded-control text-sm">
                <option value="">جميع البوابات</option>
                @foreach(App\Services\PaymentGateways::LABELS as $key=>$label)
                    <option value="{{ $key }}" @selected(request('gateway')===$key)>{{ $label }}</option>
                @endforeach
            </select>
            <x-ui.button type="submit" variant="obsidian">بحث</x-ui.button>
            @if(request()->anyFilled(['q','status','gateway']))<a class="text-sm text-brand-cobalt" href="{{ url()->current() }}">مسح الفلاتر</a>@endif
        </form>
        <div class="divide-y divide-line">
            @forelse($invoices as $invoice)
                <a href="{{ route('billing.show',$invoice) }}" class="ds-focus py-5 flex flex-wrap items-center gap-4 hover:bg-surface">
                    <div class="flex-1 min-w-48">
                        <strong class="block break-words">{{ $invoice->plan_name }}</strong>
                        <span class="text-xs text-brand-saudi">{{ App\Models\Invoice::KINDS[$invoice->kind] }}</span>
                        @unless($teacher)<p class="mt-1 text-sm">{{ $invoice->buyer }}</p>@endunless
                        <bdi class="text-xs text-ink-secondary break-all">{{ $invoice->number }}</bdi>
                    </div>
                    <div class="text-sm">
                        <p>{{ $invoice->price() }} ر.س</p>
                        <p class="text-ink-secondary text-xs mt-1">{{ $invoice->created_at->toDateString() }}</p>
                        @if($invoice->provider_id)
                            <p class="text-ink-secondary text-xs mt-1">{{ App\Services\PaymentGateways::LABELS[$invoice->gateway] }}</p>
                        @endif
                    </div>
                    <div class="sm:min-w-40">
                        <x-ui.badge :variant="match($invoice->status){'paid'=>'success','pending'=>'warning',default=>'neutral'}">{{ $invoice->statusLabel() }}</x-ui.badge>
                        @if($invoice->subscription)
                            <p class="text-xs text-ink-secondary mt-2">{{ $invoice->subscription->state() }} · {{ $invoice->valid_until }}</p>
                        @endif
                    </div>
                    <span class="text-sm font-medium text-brand-cobalt">التفاصيل</span>
                </a>
            @empty
                <p class="py-12 text-center text-ink-secondary">{{ request()->anyFilled(['q','status','gateway'])?'لا توجد نتائج مطابقة.':'لم تُصدر أي فاتورة بعد.' }}</p>
            @endforelse
        </div>
        <x-pages :items="$invoices"/>
    </section>
</x-platform>
