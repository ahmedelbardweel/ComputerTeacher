<x-platform title="تفاصيل الفاتورة">
    @php($teacher = auth()->user()->can('teacher'))
    @php($subscription = $invoice->subscription)
    <div class="max-w-4xl mx-auto space-y-5">
        <div class="flex items-center justify-between gap-3 print:hidden">
            <a href="{{ route($teacher?'teacher.billing':'billing.index',['mode'=>$invoice->mode]) }}" class="text-brand-cobalt text-sm">العودة إلى الفواتير</a>
            <x-ui.button variant="outline" size="sm" onclick="window.print()">طباعة الفاتورة</x-ui.button>
        </div>
        <section class="bg-white border border-line rounded-card p-5 sm:p-8">
            <div class="flex flex-wrap items-center gap-3 justify-between">
                <div class="flex items-center gap-2.5">
                    <img src="{{ asset('images/logo.png') }}" alt="معلم الحاسب" class="h-7 w-auto shrink-0 object-contain">
                    <h2 class="ds-section-title">{{ $invoice->kind==='trial'?'إثبات تجربة مجانية':'فاتورة '.App\Models\Invoice::KINDS[$invoice->kind] }} · معلم الحاسب</h2>
                </div>
                <x-ui.badge :variant="match($invoice->status){'paid'=>'success','pending'=>'warning',default=>'neutral'}">{{ $invoice->statusLabel() }}</x-ui.badge>
            </div>
            <p class="mt-1 text-sm text-ink-secondary break-all"><bdi>{{ $invoice->number }}</bdi></p>
            @if($invoice->kind==='trial')
                <p class="text-sm font-medium mt-3">تجربة مجانية دون خصم أو تجديد تلقائي.</p>
            @elseif($invoice->mode==='test')
                <p class="text-sm font-medium mt-3">فاتورة تجريبية · دون تحصيل حقيقي @if(app()->isProduction()) · لا تفتح المحتوى المدفوع @endif</p>
            @endif
            <dl class="grid sm:grid-cols-2 gap-5 my-6">
                @foreach(['المعلم'=>$invoice->buyer,'تاريخ الإصدار'=>$invoice->created_at->format('Y-m-d H:i'),'الباقة'=>$invoice->plan_name,'نهاية الاشتراك'=>$invoice->valid_until,'بوابة الدفع'=>App\Services\PaymentGateways::LABELS[$invoice->gateway]??'لم تُحدّد بعد','تاريخ السداد'=>$invoice->paid_at?->format('Y-m-d H:i')] as $label=>$value)
                    @if($value!==null)
                        <div><dt class="text-xs text-ink-secondary">{{ $label }}</dt><dd class="mt-1 font-medium break-words"><bdi>{{ $value }}</bdi></dd></div>
                    @endif
                @endforeach
            </dl>
            <p class="text-sm text-ink-secondary mb-4">حد الأجهزة عند الطلب {{ $invoice->device_limit }}</p>
            <h3 class="font-medium mb-3">المقررات المشمولة</h3>
            <ul class="text-sm text-ink-secondary space-y-3">
                @foreach($invoice->offerings as $item)
                    <li>{{ $item->pivot->label }}</li>
                @endforeach
            </ul>
            @include('billing.breakdown')
            <div class="mt-6 border-t border-line pt-5 flex flex-wrap justify-between items-center gap-2">
                <strong>الإجمالي</strong>
                <strong class="text-2xl text-brand-cobalt">{{ $invoice->price() }} ر.س</strong>
            </div>
            @unless($invoice->pricing['seller']['enabled']??false)<p class="mt-3 text-xs text-ink-secondary">مستند داخلي غير ضريبي.</p>@endunless
        </section>
        @include('billing.actions')
        @if($subscription)
            <section class="bg-white rounded-card border border-line p-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="ds-section-title">الاشتراك {{ $subscription->state() }}</h2>
                    <p class="text-sm text-ink-secondary mt-2">من {{ $subscription->starts_on }} حتى {{ $subscription->ends_on }}</p>
                    <p class="text-sm mt-2">الحد الحالي للأجهزة {{ $subscription->device_limit }}</p>
                    @if($teacher)
                        <a class="print:hidden text-sm text-brand-saudi" href="{{ route('security.index') }}">إدارة أجهزتي</a>
                    @endif
                </div>
                @if($invoice->status==='paid' && $subscription->ends_on>=today()->toDateString())
                    @can('manage-services')
                        <x-ui.button class="print:hidden" variant="outline" :href="route('services.subscription',$subscription)"><x-icon name="toolbox"/> تخصيص خدمات الاشتراك</x-ui.button>
                    @endcan
                    @can('manage-billing')
                        <form class="print:hidden flex flex-wrap items-end gap-2" method="post" action="{{ route('subscriptions.limit',$subscription) }}">
                            @csrf @method('PUT')
                            <div class="w-40"><x-ui.input type="number" label="حد الأجهزة" name="device_limit" :value="$subscription->device_limit" min="1" max="50" placeholder="مثال: 4" hint="بين 1 و 50 جهازًا." required/></div>
                            <x-ui.button type="submit">حفظ الحد</x-ui.button>
                            <x-ui.button variant="outline" :href="route('users.devices',$invoice->user_id)">أجهزة المعلم</x-ui.button>
                        </form>
                        <form method="post" action="{{ route('subscriptions.toggle',$subscription) }}" class="print:hidden">
                            @csrf @method('PUT')
                            <x-ui.button name="suspend" :value="$subscription->suspended_at?'0':'1'" type="submit" variant="outline">{{ $subscription->suspended_at?'استئناف الاشتراك':'إيقاف الاشتراك' }}</x-ui.button>
                        </form>
                    @endcan
                    @if($teacher && $subscription->state()==='نشط')
                        <x-ui.button :href="route('teacher.courses')" class="print:hidden">الانتقال للمقررات</x-ui.button>
                    @endif
                @endif
            </section>
        @endif
        @if($invoice->status==='pending' && $teacher)
            <section class="bg-white border border-line rounded-card p-6 print:hidden">
                @if($invoice->provider_id && !isset($available[$invoice->gateway]))
                    <p class="text-sm leading-6">بوابة هذه العملية متوقفة حاليًا. يمكنك التحقق من حالة الدفع أدناه لمعرفة نتيجة العملية السابقة.</p>
                @elseif($invoice->pay_before->isFuture())
                    <h2 class="ds-section-title">{{ $invoice->provider_id?'متابعة الدفع':'اختر بوابة الدفع' }}</h2>
                    <p class="my-3 text-sm leading-6 text-ink-secondary">أكمل الدفع قبل <bdi>{{ $invoice->pay_before->format('Y-m-d H:i T') }}</bdi>. يتم الدفع مرة واحدة عبر صفحة البوابة ولا نحفظ بيانات بطاقتك.</p>
                    <form action="{{ route('billing.pay',$invoice) }}" method="post" data-turbo="false" class="flex flex-wrap gap-3">
                        @csrf
                        @foreach(App\Services\PaymentGateways::LABELS as $key=>$label)
                            @continue($invoice->provider_id && $invoice->gateway!==$key)
                            @continue($available && !isset($available[$key]))
                            <x-ui.button type="submit" name="gateway" :value="$key" variant="cobalt" :disabled="!isset($available[$key])">
                                {{ $label }}{{ isset($available[$key])?'':' · غير متاحة' }}
                            </x-ui.button>
                        @endforeach
                    </form>
                    @if(isset($available['tap']) && (!$invoice->provider_id || $invoice->gateway==='tap'))
                        <p class="mt-3 text-xs text-ink-secondary">عند اختيار تاب، نرسل اسمك وبريدك الإلكتروني لإتمام الدفع.</p>
                    @endif
                @else
                    <p>انتهت مهلة الدفع. تحقّق من حالة الفاتورة قبل تقديم طلب آخر.</p>
                @endif
                @unless($invoice->provider_id)
                    <form action="{{ route('billing.cancel',$invoice) }}" method="post" class="mt-5">
                        @csrf
                        <button type="submit" class="ds-focus cursor-pointer text-danger text-sm">إلغاء الطلب</button>
                    </form>
                @endunless
            </section>
        @endif
        @if($teacher && in_array($invoice->status,['expired','canceled']))
            <x-ui.button class="print:hidden" :href="route('teacher.plans')">العودة للباقات وطلب اشتراك جديد</x-ui.button>
        @endif
        @if($invoice->provider_id && in_array($invoice->status,['pending','paid']))
            <form class="print:hidden" method="post" action="{{ route('billing.verify',$invoice) }}">
                @csrf
                <x-ui.button type="submit" variant="outline">التحقق من حالة الدفع</x-ui.button>
            </form>
        @endif
    </div>
</x-platform>
