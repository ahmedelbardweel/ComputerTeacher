@if($invoice->pricing && $invoice->kind!=='trial')
    @php
        $price=$invoice->pricing;
        $seller=$price['seller'];
    @endphp
    <div class="mt-4 border-t border-line pt-4 space-y-2 text-sm">
        @if($seller['seller']??null)
            <p>{{ $seller['seller'] }} · {{ $seller['address']??'' }}</p>
            @if($seller['registration']??null)<p>السجل التجاري {{ $seller['registration'] }}</p>@endif
        @endif
        @if($seller['enabled']??false)
            <p>الرقم الضريبي {{ $seller['vat'] }}</p>
            <p class="text-xs text-ink-secondary">تفصيل ضريبي داخلي وفق إعدادات المنشأة. لم يتم الربط مع هيئة الزكاة والضريبة والجمارك.</p>
        @endif
        <p>السعر الأصلي {{ number_format($price['subtotal']/100,2) }} ر.س</p>
        @if($price['discount'])
            <p class="text-brand-saudi">خصم {{ $price['offer'] }} {{ $price['code'] }} · {{ number_format($price['discount']/100,2) }} ر.س</p>
        @endif
        @if($seller['enabled']??false)
            <p>الصافي قبل الضريبة {{ number_format($price['base']/100,2) }} ر.س</p>
            <p>ضريبة القيمة المضافة ({{ $price['rate']/100 }}%) · {{ number_format($price['tax']/100,2) }} ر.س</p>
        @endif
        @if($seller['note']??null)<p class="text-xs text-ink-secondary">{{ $seller['note'] }}</p>@endif
    </div>
@endif
