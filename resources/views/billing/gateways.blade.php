<x-platform title="إعدادات بوابات الدفع">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-ink-secondary">اضبط كل بوابة على حدة، ثم احفظ إعداداتها لتطبيقها على الطلبات الجديدة.</p>
        <x-ui.button variant="outline" :href="route('billing.index')">سجل الفواتير</x-ui.button>
    </div>
    <section class="mb-4 flex items-start gap-3 rounded-card border border-line bg-canvas p-4">
        <span class="shrink-0 text-brand-saudi"><x-icon name="billing.index"/></span>
        <div class="space-y-1">
            <h2 class="ds-section-title">الدفع المتاح للمعلمين</h2>
            <p class="text-sm">
                @if($available)
                    {{ implode('، ',$available) }}
                    <x-ui.badge :variant="$mode==='test'?'warning':'success'">{{ App\Services\PaymentGateways::MODES[$mode] }}</x-ui.badge>
                @else
                    لا توجد بوابة متاحة حاليًا.
                @endif
            </p>
            <p class="text-xs leading-6 text-ink-secondary">
                عند تفعيل الدفع الفعلي تختفي البوابات التجريبية من صفحة الدفع. إيقاف البوابة لا يلغي مدفوعات بدأت سابقًا.
            </p>
        </div>
    </section>
    <div class="grid gap-4 lg:grid-cols-2">
        @foreach($cards as $key=>$card)
            @php($label = App\Services\PaymentGateways::LABELS[$key])
            @php($retry = old('form_gateway')===$key)
            <form method="post" action="{{ route('gateways.update',$key) }}" class="flex flex-col gap-4 min-w-0 rounded-card border border-line bg-canvas p-4 sm:p-5">
                @csrf
                @method('PUT')
                <input type="hidden" name="form_gateway" value="{{ $key }}">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-line">
                    <div class="flex items-center gap-2">
                        <h2 class="ds-section-title">{{ $label }}</h2>
                        @if(!$card['enabled'])
                            <x-ui.badge variant="neutral">متوقفة</x-ui.badge>
                        @elseif(isset($available[$key]))
                            <x-ui.badge variant="success">متاحة</x-ui.badge>
                        @else
                            <x-ui.badge variant="warning">غير متاحة</x-ui.badge>
                        @endif
                    </div>
                    <input type="hidden" name="enabled" value="0">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-medium">
                        <input type="checkbox" name="enabled" value="1" class="size-4 accent-brand-saudi" @checked($retry?old('enabled'):$card['enabled'])>
                        تفعيل البوابة
                    </label>
                </div>
                <fieldset>
                    <legend class="mb-2 text-xs font-medium text-ink-secondary">وضع الدفع</legend>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach(App\Services\PaymentGateways::MODES as $value=>$title)
                            <label class="cursor-pointer rounded-control border border-line px-3 py-2.5 has-checked:bg-brand-saudi-soft has-checked:border-brand-saudi">
                                <span class="flex items-center gap-2 text-sm font-medium">
                                    <input type="radio" name="mode" value="{{ $value }}" class="size-4 accent-brand-saudi" @checked(($retry?old('mode'):$card['mode'])===$value)>
                                    {{ $title }}
                                </span>
                                <span class="mt-1 block text-xs text-ink-secondary">{{ $value==='test'?'دون خصم مالي':'تحصيل حقيقي' }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                @foreach(['test'=>'المفتاح السري التجريبي','live'=>'المفتاح السري الفعلي'] as $value=>$field)
                    <div>
                        <div class="mb-1.5 flex flex-wrap items-center justify-between gap-1">
                            <label class="text-xs font-medium" for="{{ $key }}-{{ $value }}">{{ $field }}</label>
                            <x-ui.badge :variant="$card[$value.'_saved']?'mint':'neutral'">{{ $card[$value.'_saved']?'محفوظ':'غير مضاف' }}</x-ui.badge>
                        </div>
                        <x-ui.input id="{{ $key }}-{{ $value }}" name="{{ $value }}_secret" type="password"
                            dir="ltr" placeholder="sk_{{ $value }}_…" maxlength="512" autocomplete="new-password" spellcheck="false"
                            :hint="$card[$value.'_saved'] ? 'المفتاح محفوظ ومشفّر؛ اترك الحقل فارغًا للاحتفاظ به.' : ($value==='test' ? 'انسخ المفتاح السري التجريبي (Secret Test Key) من لوحة '.$label.'.' : 'انسخ المفتاح السري الفعلي (Secret Live Key) عند جاهزية التحصيل الحقيقي.')"/>
                    </div>
                @endforeach
                @if($key==='tap')
                    <x-ui.input label="معرّف التاجر في تاب (اختياري)" name="merchant_id" maxlength="100" dir="ltr"
                        :value="$card['merchant_id']" autocomplete="off" placeholder="مثال: 12345678" hint="يُستخدم فقط عند ربط حسابات متعددة داخل بوابة تاب."/>
                @endif
                <div class="mt-auto pt-3 border-t border-line">
                    <p class="mb-3 text-xs text-ink-secondary leading-5">اترك حقل المفتاح فارغًا للاحتفاظ بالمفتاح المحفوظ.</p>
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button type="submit" class="grow">حفظ إعدادات {{ $key==='tap'?'تاب':'ميسّر' }}</x-ui.button>
                        <x-ui.button type="button" variant="outline" class="grow" data-test-url="{{ route('gateways.test',$key,false) }}"
                            aria-controls="connection-{{ $key }}" aria-label="اختبار الاتصال ببوابة {{ $label }}">اختبار الاتصال</x-ui.button>
                    </div>
                    <div id="connection-{{ $key }}" role="status" aria-live="polite" aria-atomic="true"
                        class="mt-3 rounded-control border border-line bg-surface px-3 py-2 text-xs leading-6 text-ink-secondary
                        data-[state=success]:border-brand-saudi-border data-[state=success]:bg-success-soft data-[state=success]:text-brand-saudi
                        data-[state=error]:border-red-200 data-[state=error]:bg-danger-soft data-[state=error]:text-danger" hidden></div>
                </div>
            </form>
        @endforeach
    </div>
    <div class="mt-4 flex items-start gap-2 rounded-control border border-line p-4 bg-canvas text-xs leading-6 text-ink-secondary">
        <span class="shrink-0 text-brand-saudi"><x-icon name="lock"/></span>
        <div>
            <p>يختبر الزر مفتاح الوضع المختار، ويستخدم المفتاح المحفوظ إذا تركت الحقل فارغًا. لا يحفظ الاختبار أي تغيير ولا ينفّذ دفعة.</p>
            <p>نجاح الاختبار يؤكد قبول المفتاح للقراءة فقط. تُحفظ المفاتيح مشفّرة عند الضغط على زر الحفظ.</p>
            @unless($liveAllowed)
                <p class="font-medium">يمكن حفظ إعدادات الوضع الفعلي هنا. التحصيل الفعلي متوقف حتى يعمل الموقع في بيئة الإنتاج عبر HTTPS.</p>
            @endunless
        </div>
    </div>
</x-platform>
