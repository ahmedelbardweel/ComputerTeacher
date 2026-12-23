<div class="grid lg:grid-cols-2 gap-4">
    <section class="bg-canvas p-5 border border-line rounded-card">
        <h2 class="ds-section-title mb-3">المبيعات والأرباح · ر.س</h2>
        @foreach(['المبيعات قبل الاسترداد'=>$totals['revenue']+$refunds,'المبالغ المستردة'=>$refunds,'الضريبة بعد الاسترداد'=>$tax,'المصاريف المسجلة'=>$expenses->sum('amount'),'الربح التقديري'=>$profit] as $label=>$value)
            <div class="flex justify-between items-center text-sm border-t border-line py-3"><span>{{ $label }}</span><bdi class="font-semibold">{{ $money($value) }}</bdi></div>
        @endforeach
        <p class="text-xs leading-6 text-ink-secondary">يُنسب الاسترداد إلى فترة الدفع الأصلية. الربح التقديري يخصم الضريبة والمصاريف المسجّلة فقط. لا تدخل المصاريف الفعلية في الوضع التجريبي.</p>
    </section>
    <section class="bg-canvas p-5 border border-line rounded-card">
        <h2 class="ds-section-title mb-3">المقررات الأكثر اشتراكًا</h2>
        <p class="text-xs text-ink-secondary mb-3">يُحسب المقرر مرة لكل فاتورة مدفوعة، بما فيها التجديدات والإضافات.</p>
        @forelse($courses as $course)
            <div class="flex flex-wrap gap-2 justify-between border-t border-line py-3 text-sm"><span>{{ $loop->iteration }} · {{ $course->name }}</span><span>{{ $course->purchases }} عملية · {{ $course->teachers }} معلم</span></div>
        @empty<p class="text-sm text-ink-secondary py-4">لا توجد اشتراكات بمقررات خلال الفترة.</p>@endforelse
    </section>
</div>
@can('owner')
@if($mode==='live')
    <section class="rounded-card bg-canvas border border-line p-5">
        <h2 class="ds-section-title">المصاريف التشغيلية</h2>
        <form method="post" class="grid sm:grid-cols-2 lg:grid-cols-4 items-end gap-3 my-4 print:hidden" action="{{ route('expenses.store') }}">
            @csrf
            <x-ui.input name="description" required maxlength="120" label="وصف المصروف" placeholder="مثال: رسوم بوابات الدفع أو الاستضافة" hint="وصف مختصر للمصروف."/>
            <x-ui.input type="number" name="amount" required min="0.01" max="99999999" step="0.01" label="المبلغ بالريال" placeholder="مثال: 250.00" hint="المبلغ بالريال السعودي."/>
            <x-ui.input type="date" name="spent_on" dir="ltr" required :value="$to" :max="today()->toDateString()" label="تاريخ الصرف" hint="تاريخ سداد المصروف."/>
            <x-ui.button type="submit">تسجيل المصروف</x-ui.button>
        </form>
        @foreach($expenses as $entry)
            <div class="flex flex-wrap gap-3 items-center border-t border-line py-2 text-sm">
                <bdi>{{ $entry->spent_on }}</bdi><span class="grow">{{ $entry->description }}</span>
                <bdi>{{ $money($entry->amount) }} ر.س</bdi>
                <form method="post" class="print:hidden" action="{{ route('expenses.remove',$entry->id) }}" onsubmit="return confirm('حذف هذا المصروف؟')">@csrf @method('DELETE')<x-ui.button type="submit" size="sm" variant="ghost">حذف</x-ui.button></form>
            </div>
        @endforeach
    </section>
@endif
@endcan
