@if($invoice->valid_from || $invoice->parent_invoice_id)
    <p class="text-sm text-ink-secondary">بداية التغطية <bdi>{{ $invoice->valid_from }}</bdi>
        @if($invoice->parent_invoice_id)
            · <a class="text-brand-saudi hover:underline" href="{{ route('billing.show',$invoice->parent_invoice_id) }}">الاشتراك الأصلي</a>
        @endif
    </p>
@endif
@if($invoice->addons->isNotEmpty())
    <section class="bg-canvas rounded-card border border-line p-4 print:hidden">
        <h3 class="ds-section-title mb-2">المقررات المضافة</h3>
        @foreach($invoice->addons as $child)
            <a class="block text-brand-saudi py-1" href="{{ route('billing.show',$child) }}">{{ $child->offerings->first()?->pivot->label }} · {{ $child->price() }} ر.س</a>
        @endforeach
    </section>
@endif
@if($renewable || $extras->isNotEmpty())
    <section class="grid sm:grid-cols-2 gap-4 print:hidden">
        @if($renewable)
            <form class="p-4 bg-canvas border border-line rounded-card space-y-3" action="{{ route('teacher.extend',$invoice) }}" method="post">
                @csrf
                <input type="hidden" name="revision" value="{{ $invoice->plan->revision }}">
                <input type="hidden" name="kind" value="renewal">
                <h2 class="ds-section-title">تجديد الاشتراك</h2>
                <p class="text-xs leading-6 text-ink-secondary">تبدأ المدة الجديدة بعد انتهاء الحالية حسب الباقة المتاحة الآن وحتى نهاية الفصل. الإضافات مستقلة.</p>
                <x-ui.input name="coupon" placeholder="مثال: SCHOOL25 (اختياري)" hint="أدخل كود الخصم إن وجد قبل التجديد." aria-label="كود الخصم" maxlength="40"/>
                <x-ui.button type="submit">مراجعة التجديد</x-ui.button>
            </form>
        @endif
        @if($extras->isNotEmpty())
            <form class="p-4 min-w-0 bg-canvas border border-line rounded-card space-y-3" action="{{ route('teacher.extend',$invoice) }}" method="post">
                @csrf
                <input type="hidden" name="revision" value="{{ $invoice->plan->revision }}">
                <input type="hidden" name="kind" value="addon">
                <h2 class="ds-section-title">إضافة مقرر</h2>
                <p class="text-xs leading-6 text-ink-secondary">سعر ثابت حتى {{ $subscription->ends_on }} بنفس حد الأجهزة. راجع الإجمالي قبل الدفع.</p>
                <select name="offering" required aria-label="المقرر الإضافي" class="w-full ds-focus rounded-control border border-line h-9 bg-canvas px-2">
                    @foreach($extras as $extra)<option value="{{ $extra->id }}">{{ number_format($extra->addon_amount/100,2) }} ر.س · {{ $extra->label() }}</option>@endforeach
                </select>
                <x-ui.button type="submit">مراجعة الإضافة</x-ui.button>
            </form>
        @endif
    </section>
@endif
@if($invoice->status==='paid' && $invoice->amount>0 && $invoice->mode==='live' && ($teacher||auth()->user()->can('manage-billing')))
    <form class="print:hidden" action="{{ route('billing.email',$invoice) }}" method="post">
        @csrf
        <x-ui.button type="submit" variant="outline"><x-icon name="messages.index"/> إرسال نسخة لبريد المعلم الموثّق</x-ui.button>
    </form>
@endif
@if($refund)
    <section class="bg-canvas border border-line rounded-card p-4 print:hidden">
        <h3 class="ds-section-title">طلب الاسترداد · {{ App\Http\Controllers\RefundController::STATES[$refund->status] }}</h3>
        <p class="mt-2 text-sm break-words">{{ $refund->reason }}</p>
        @if($refund->response)<p class="mt-2 text-sm break-words">رد الإدارة · {{ $refund->response }}</p>@endif
    </section>
@elseif($teacher && $invoice->status==='paid' && $invoice->amount>0 && $invoice->provider_id)
    <details class="print:hidden rounded-card bg-canvas border border-line p-4">
        <summary class="cursor-pointer text-sm font-medium">طلب استرداد كامل المبلغ</summary>
        <form method="post" action="{{ route('teacher.refund',$invoice) }}" class="mt-3 space-y-3">
            @csrf
            <textarea name="reason" required minlength="5" maxlength="1500" class="ds-focus border border-line w-full rounded-control p-3 text-sm placeholder:text-ink-muted" placeholder="اشرح سبب طلب الاسترداد بوضوح (مثال: الاشتراك بالخطأ في باقة أخرى)..." aria-label="سبب طلب الاسترداد"></textarea>
            <p class="text-xs text-ink-secondary">يُراجع الطلب من الإدارة. يبقى الاشتراك بحالته لحين تأكيد البوابة.</p>
            <x-ui.button type="submit" variant="outline">إرسال طلب الاسترداد</x-ui.button>
        </form>
    </details>
@endif
