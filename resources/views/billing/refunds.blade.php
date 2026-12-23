<x-platform title="طلبات الاسترداد">
    <form class="mb-4 flex flex-wrap items-center gap-3">
        <select name="status" aria-label="حالة الطلب" class="ds-focus bg-canvas h-9 border border-line rounded-control px-2">
            <option value="">كل الحالات</option>
            @foreach(App\Http\Controllers\RefundController::STATES as $key=>$label)<option value="{{ $key }}" @selected(request('status')===$key)>{{ $label }}</option>@endforeach
        </select>
        <select name="mode" aria-label="وضع الدفع" class="ds-focus bg-canvas h-9 border border-line rounded-control px-2">
            <option value="">كل الفواتير</option>
            <option value="live" @selected(request('mode')==='live')>فعلية</option>
            <option value="test" @selected(request('mode')==='test')>تجريبية</option>
        </select>
        <x-ui.button type="submit">تصفية</x-ui.button>
        <x-ui.button variant="outline" :href="route('billing.index')">الفواتير</x-ui.button>
    </form>
    <p class="mb-4 text-sm text-ink-secondary leading-6">بعد قبول الطلب، نفّذ رد المبلغ من حساب التاجر ثم تحقّق من حالة الدفع في الفاتورة. يتوقف الوصول عند تأكيد البوابة للاسترداد.</p>
    <div class="space-y-4">
        @forelse($refunds as $row)
            <section class="bg-canvas p-5 rounded-card border border-line">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="ds-section-title break-words">{{ $row->buyer }} · {{ $row->plan_name }}</h2>
                    <x-ui.badge :variant="$row->mode==='live'?'mint':'warning'">{{ $row->mode==='live'?'فعلي':'تجريبي' }}</x-ui.badge>
                    <x-ui.badge variant="neutral">{{ App\Http\Controllers\RefundController::STATES[$row->status] }}</x-ui.badge>
                    <strong class="ms-auto">{{ number_format($row->amount/100,2) }} ر.س</strong>
                </div>
                <p class="text-xs mt-2 text-ink-secondary break-all">{{ $row->created_at }} · {{ $row->gateway }} · <a class="text-brand-saudi hover:underline" href="{{ route('billing.show',$row->invoice_id) }}">الفاتورة {{ $row->number }}</a></p>
                <p class="text-sm mt-4 break-words">{{ $row->reason }}</p>
                @if($row->response)<p class="mt-2 text-sm text-brand-saudi break-words">رد الإدارة · {{ $row->response }}</p>@endif
                @if($row->status==='pending' && auth()->user()->can('manage-billing'))
                    <form method="post" action="{{ route('refunds.review',$row->id) }}" class="flex flex-wrap items-end gap-3 mt-4">
                        @csrf @method('PUT')
                        <div class="grow basis-48"><x-ui.input name="response" label="رسالة للمعلم" placeholder="مثال: تمت الموافقة على الاسترداد وسيُعاد المبلغ خلال 3-5 أيام عمل." hint="رسالة توضيحية تصل للمعلم مع قرار الطلب." required maxlength="1000"/></div>
                        <x-ui.button type="submit" name="status" value="approved">قبول الطلب</x-ui.button>
                        <x-ui.button type="submit" name="status" value="rejected" variant="outline">رفض الطلب</x-ui.button>
                    </form>
                @endif
            </section>
        @empty
            <p class="text-center bg-canvas border border-line rounded-card text-ink-secondary py-12">لا توجد طلبات استرداد مطابقة.</p>
        @endforelse
    </div>
    <x-pages :items="$refunds"/>
</x-platform>
