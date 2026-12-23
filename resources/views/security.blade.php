<x-platform :title="$own?'الأجهزة وسجل الدخول':'أجهزة المستخدم وسجل الدخول'">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <h2 class="ds-section-title break-words">{{ $member->name }}</h2>
            <bdi class="text-xs text-ink-secondary break-all">{{ $member->email }}</bdi>
        </div>
        <x-ui.button variant="outline" :href="route($own?'account':'users.index')">{{ $own?'العودة لحسابي':'المستخدمون' }}</x-ui.button>
    </div>
    @if($subscriptions->isNotEmpty())
        <section class="mb-4 rounded-card border border-line bg-canvas p-5">
            <h2 class="ds-section-title">الأجهزة حسب الاشتراك</h2>
            <p class="mt-1 text-sm leading-6 text-ink-secondary">يُحتسب كل متصفح عند أول معاينة أو تحميل لملف مدفوع. تسجيل الخروج يحرّر مقعده في جميع الاشتراكات.</p>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach($subscriptions as $subscription)
                    @php($used=$slots->where('subscription_id',$subscription->id)->count())
                    <a href="{{ route('billing.show',$subscription->invoice) }}" class="ds-focus rounded-control border border-line p-4 hover:border-line-strong">
                        <strong class="block mb-2 text-sm break-words">{{ $subscription->invoice->plan_name }}</strong>
                        <x-ui.badge :variant="$used>=$subscription->device_limit?'warning':'mint'">{{ $used }} من {{ $subscription->device_limit }} أجهزة</x-ui.badge>
                        <span class="text-xs text-ink-secondary">حتى {{ $subscription->ends_on }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
    <section class="mb-4 rounded-card border border-line bg-canvas p-5">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-2">
            <h2 class="ds-section-title">الأجهزة المسجّلة <x-ui.badge variant="neutral">{{ $devices->count() }}</x-ui.badge></h2>
            @if($own && $devices->count()>1)
                <form method="post" action="{{ route('security.others') }}" onsubmit="return confirm('تسجيل الخروج من كل الأجهزة الأخرى؟')">
                    @csrf @method('DELETE')
                    <x-ui.button type="submit" variant="outline" size="sm">تسجيل خروج الأجهزة الأخرى</x-ui.button>
                </form>
            @endif
        </div>
        <div class="divide-y divide-line">
            @forelse($devices as $device)
                <div class="flex flex-wrap items-center gap-3 py-4">
                    <span class="grid size-10 place-items-center rounded-nav bg-brand-saudi-soft text-brand-saudi"><x-icon name="security.index"/></span>
                    <div class="min-w-36 flex-1">
                        <bdi class="text-sm font-semibold">{{ $device->label }}</bdi>
                        @if($current===$device->id)<x-ui.badge variant="success">هذا الجهاز</x-ui.badge>@endif
                        <p class="mt-1 text-xs leading-6 text-ink-secondary break-all"><bdi>{{ $device->ip_address }}</bdi> · آخر نشاط <bdi>{{ $device->last_seen_at }}</bdi></p>
                        @foreach($subscriptions as $subscription)
                            @if($slots->where('device_id',$device->id)->contains('subscription_id',$subscription->id))
                                <x-ui.badge variant="mint">{{ $subscription->invoice->plan_name }}</x-ui.badge>
                            @endif
                        @endforeach
                    </div>
                    @if($current!==$device->id)
                        <form method="post" action="{{ $own?route('security.remove',$device->id):route('users.devices.remove',[$member,$device->id]) }}" onsubmit="return confirm('إنهاء جلسة هذا الجهاز؟')">
                            @csrf @method('DELETE')
                            <x-ui.button type="submit" variant="outline" size="sm" class="text-danger">إنهاء الجلسة</x-ui.button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-sm text-ink-secondary py-4">لا توجد أجهزة مسجّلة.</p>
            @endforelse
        </div>
    </section>
    <section class="rounded-card border border-line bg-canvas p-5">
        <h2 class="ds-section-title mb-3">سجل تسجيل الدخول</h2>
        <div class="divide-y divide-line">
            @forelse($events as $event)
                <div class="flex flex-wrap items-center gap-3 py-3 text-sm">
                    <x-ui.badge :variant="$event->result==='failed'?'danger':'success'">{{ match($event->result){'failed'=>'محاولة فاشلة','remembered'=>'دخول تلقائي',default=>'دخول ناجح'} }}</x-ui.badge>
                    <bdi class="min-w-36 flex-1">{{ $event->label }}</bdi>
                    <bdi class="text-xs text-ink-secondary break-all">{{ $event->ip_address }}</bdi>
                    <bdi class="text-xs text-ink-secondary">{{ $event->created_at }}</bdi>
                </div>
            @empty
                <p class="text-sm text-ink-secondary">لا توجد محاولات دخول مسجّلة بعد.</p>
            @endforelse
        </div>
        <x-pages :items="$events"/>
        <p class="mt-3 text-xs text-ink-secondary">التوقيت المعروض حسب {{ config('app.timezone') }}.</p>
    </section>
</x-platform>
