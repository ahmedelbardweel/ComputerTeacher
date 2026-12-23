<x-platform title="نظرة عامة">
    <section class="relative overflow-hidden rounded-card border border-brand-saudi-deep/30 bg-brand-saudi text-white mb-4 flex items-center justify-between gap-4 px-5 sm:px-7 py-5">
        <div class="min-w-0">
            <p class="text-xs font-medium text-white/80 mb-1">لوحة الإدارة</p>
            <h2 class="text-2xl sm:text-3xl font-bold leading-snug truncate">أهلًا، {{ Str::before(auth()->user()->name,' ') }}</h2>
            <p class="mt-1 text-sm text-white/85">إليك ملخّص حسابات المنصة اليوم.</p>
            <div class="mt-4 flex flex-wrap gap-2">
                @can('manage-users')
                    <x-ui.button variant="white" :href="route('users.create')"><x-icon name="add"/> إضافة مستخدم</x-ui.button>
                @elsecan('manage-content')
                    <x-ui.button variant="white" :href="route('academics')">إدارة الهيكل الدراسي <x-icon name="arrow"/></x-ui.button>
                @endcan
                @can('view-finance')
                    <x-ui.button variant="deep" :href="route('reports.index')"><x-icon name="reports.index"/> التقارير والإحصائيات</x-ui.button>
                @endcan
            </div>
        </div>
        <x-desk class="hidden sm:block w-2/5 max-h-44"/>
    </section>

    <section class="grid grid-cols-2 xl:grid-cols-4 gap-3 mb-4">
        @foreach([
            ['إجمالي الحسابات',$totals->total,'users.index','bg-brand-saudi-soft text-brand-saudi border border-brand-saudi-border'],
            ['المعلمون',$totals->teachers??0,'account','bg-brand-saudi-soft text-brand-saudi border border-brand-saudi-border'],
            ['حسابات نشطة',$totals->active??0,'roles','bg-success-soft text-success border border-brand-saudi-border'],
            ['حسابات موقوفة',$totals->total-$totals->active,'pause','bg-warning-soft text-warning border border-amber-200'],
        ] as [$label,$count,$icon,$color])
            <article class="bg-canvas border border-line p-4 rounded-card">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-ink-secondary">{{ $label }}</span>
                    <span class="rounded-control grid place-items-center shrink-0 size-8 {{ $color }}"><x-icon :name="$icon"/></span>
                </div>
                <strong class="text-2xl font-bold mt-2 block text-ink">{{ number_format($count) }}</strong>
            </article>
        @endforeach
    </section>

    <div class="grid gap-3 xl:grid-cols-3">
        @can('view-users')
            <section class="bg-canvas border border-line rounded-card p-4 xl:col-span-2 min-w-0">
                <div class="mb-3 pb-2.5 border-b border-line flex justify-between items-center">
                    <h2 class="ds-section-title">أحدث الحسابات</h2>
                    <a class="text-xs font-medium text-brand-saudi flex items-center gap-1.5 hover:underline" href="{{ route('users.index') }}">عرض الكل <x-icon name="arrow"/></a>
                </div>
                <x-members :users="$recent" compact/>
            </section>
        @endcan

        <section @class(['bg-canvas border border-line rounded-card p-4','xl:col-span-3'=>!auth()->user()->can('view-users')])>
            <h2 class="ds-section-title mb-3 pb-2.5 border-b border-line">توزيع الأدوار</h2>
            @foreach(App\Role::cases() as $role)
                @php($count=$counts[$role->value]??0)
                <div class="mb-3 flex gap-2.5 items-center">
                    <span class="w-24 text-xs text-ink-secondary">{{ $role->label() }}</span>
                    <div class="grow h-2 bg-surface border border-line/60 rounded-[5px] overflow-hidden">
                        <div class="h-full bg-brand-saudi rounded-[5px]" style="width: {{ $count*100/max(1,$totals->total) }}%"></div>
                    </div>
                    <span class="text-xs font-semibold tabular-nums">{{ $count }}</span>
                </div>
            @endforeach
            <a href="{{ route('roles') }}" class="block text-xs font-medium text-brand-saudi pt-2.5 border-t border-line hover:underline">تفاصيل الصلاحيات</a>
        </section>
    </div>

    @can('manage-messages')
        <section class="bg-canvas border border-line rounded-card p-4 mt-3 flex flex-wrap gap-3 items-center justify-between">
            <div>
                <h2 class="ds-section-title">البريد ورسائل الجوال</h2>
                <p class="mt-1 text-xs text-ink-secondary">إعداد Brevo وتقنيات واختبار إرسال رسائل الحساب.</p>
            </div>
            <x-ui.button variant="outline" :href="route('messages.index')"><x-icon name="messages.index"/> إعدادات الإرسال</x-ui.button>
        </section>
    @endcan
    @can('view-finance')
        <section class="bg-canvas border border-line rounded-card p-4 mt-3 flex flex-wrap gap-3 items-center justify-between">
            <div>
                <h2 class="ds-section-title">بوابات الدفع @if($mode==='test')<x-ui.badge variant="warning">وضع الاختبار</x-ui.badge>@endif</h2>
                <div class="mt-2 flex flex-wrap gap-3">
                    @foreach(App\Services\PaymentGateways::LABELS as $key=>$name)
                        <span class="text-xs">{{ $name }} <x-ui.badge :variant="isset($available[$key])?'success':'neutral'">{{ isset($available[$key])?'مهيأة':'غير مهيأة' }}</x-ui.badge></span>
                    @endforeach
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                @can('manage-gateways')
                    <x-ui.button :href="route('gateways.index')">إعدادات بوابات الدفع</x-ui.button>
                @endcan
                <x-ui.button variant="outline" :href="route('billing.index')">الاشتراكات والفواتير</x-ui.button>
            </div>
        </section>
    @endcan
</x-platform>
