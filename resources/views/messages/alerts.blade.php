<x-platform title="إرسال الفواتير بالبريد">
    <section class="bg-canvas rounded-card border border-line p-5 mb-4">
        <h2 class="ds-section-title">إرسال تلقائي بعد السداد</h2>
        <p class="text-sm text-ink-secondary leading-7 mt-2">يرسل النظام نسخة الفاتورة لبريد المعلم الموثق عبر Brevo بعد تأكيد السداد الفعلي. لا تُرسل فواتير الاختبار أو التجارب المجانية. يتطلب الإرسال التلقائي تشغيل مجدول Laravel على الخادم كل دقيقة.</p>
        <form method="post" action="{{ route('invoice-mail.update') }}" class="mt-4 flex gap-3 flex-wrap items-center">
            @csrf @method('PUT')
            <input type="hidden" name="automatic" value="0">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="automatic" value="1" class="size-4 accent-brand-saudi" @checked($automatic)>تفعيل الإرسال التلقائي</label>
            <x-ui.button type="submit">حفظ الإعدادات</x-ui.button>
            <x-ui.button variant="outline" :href="route('messages.index')">إعدادات البريد</x-ui.button>
            <x-ui.button variant="outline" :href="route('billing.index')">الفواتير</x-ui.button>
        </form>
    </section>
    <section class="rounded-card bg-canvas p-5 border border-line">
        <h2 class="ds-section-title mb-3">آخر حالة إرسال لكل فاتورة</h2>
        <div class="divide-y divide-line">
            @forelse($rows as $row)
                <div class="flex flex-wrap gap-3 py-3 items-center text-sm">
                    <div class="min-w-0 grow"><strong>{{ $row->buyer }}</strong><p class="text-ink-secondary text-xs break-all">{{ $row->number }} · {{ $row->updated_at }}</p></div>
                    <x-ui.badge :variant="$row->status==='sent'?'mint':'neutral'">{{ App\Services\AlertSender::LABELS[$row->status] }}</x-ui.badge>
                    <x-ui.button size="sm" variant="outline" :href="route('billing.show',$row->invoice_id)">عرض الفاتورة</x-ui.button>
                </div>
            @empty
                <p class="text-center py-8 text-ink-secondary">لا توجد عمليات إرسال بعد.</p>
            @endforelse
        </div>
        <x-pages :items="$rows"/>
    </section>
</x-platform>
