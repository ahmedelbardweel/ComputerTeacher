<x-platform title="الاشتراكات والتسويق">
    <nav class="mb-4 flex gap-2 flex-wrap">
        <x-ui.button variant="outline" :href="route('plans.index')">الباقات والتجارب</x-ui.button>
        <x-ui.button variant="outline" href="#extras">المقررات الإضافية</x-ui.button>
        <x-ui.button variant="outline" href="#tax">إعدادات الفواتير</x-ui.button>
        <x-ui.button variant="outline" :href="route('invoice-mail.index')">بريد الفواتير</x-ui.button>
        <x-ui.button variant="outline" :href="route('refunds.index')">طلبات الاسترداد</x-ui.button>
    </nav>
    <div class="space-y-4">
        <section class="p-5 bg-canvas border border-line rounded-card">
            <h2 class="ds-section-title">كوبون أو عرض موسمي</h2>
            <p class="mt-1 mb-4 text-xs leading-6 text-ink-secondary">اترك الكود فارغًا لتطبيق العرض تلقائيًا على الاشتراكات والتجديدات. يُطبّق الخصم الأكبر فقط ويجب أن يبقى ريال واحد على الأقل. يُحجز الاستخدام إلى حين انتهاء الطلب أو إلغائه أو سداده.</p>
            <form method="post" action="{{ route('marketing.store') }}" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @csrf
                <x-ui.input name="name" label="اسم العرض" maxlength="100" required :value="old('name')" placeholder="مثال: عرض العودة للمدارس" hint="اسم يصف العرض الترويجي أو الموسمي."/>
                <x-ui.input name="code" label="كود الخصم (اختياري)" dir="ltr" maxlength="40" :value="old('code')" placeholder="SCHOOL25" hint="اتركه فارغًا لتطبيق العرض تلقائيًا بدون كود."/>
                <label class="text-xs font-medium text-ink-secondary">الباقة
                    <select name="plan_id" class="mt-1 w-full h-9 ds-focus px-2 rounded-control border border-line bg-canvas text-sm">
                        <option value="">كل الباقات</option>
                        @foreach($plans as $plan)<option value="{{ $plan->id }}" @selected(old('plan_id')==$plan->id)>{{ $plan->name }}</option>@endforeach
                    </select>
                </label>
                <label class="text-xs font-medium text-ink-secondary">نوع الخصم
                    <select name="type" class="mt-1 w-full h-9 ds-focus px-2 rounded-control border border-line bg-canvas text-sm">
                        <option value="percent">نسبة مئوية</option>
                        <option value="fixed" @selected(old('type')==='fixed')>مبلغ بالريال</option>
                    </select>
                </label>
                <x-ui.input name="value" type="number" min="0.01" step="0.01" label="قيمة الخصم" placeholder="مثال: 20" hint="النسبة المئوية أو مبلغ الخصم بالريال." required :value="old('value')"/>
                <x-ui.input name="usage_limit" type="number" min="1" max="1000000" label="عدد الاستخدامات لكل وضع دفع" placeholder="غير محدود" hint="اتركه فارغًا لاستخدام غير محدود." :value="old('usage_limit')"/>
                <x-ui.input name="starts_on" label="من تاريخ" type="date" dir="ltr" hint="بداية سريان العرض." required :value="old('starts_on',today()->toDateString())"/>
                <x-ui.input name="ends_on" label="إلى تاريخ" type="date" dir="ltr" hint="تاريخ انتهاء العرض تلقائيًا." required :value="old('ends_on')"/>
                <div class="self-end"><x-ui.button type="submit"><x-icon name="add"/> حفظ العرض</x-ui.button></div>
            </form>
        </section>
        <section class="p-5 bg-canvas border border-line rounded-card">
            <h2 class="ds-section-title mb-3">العروض والكوبونات</h2>
            <div class="divide-y divide-line">
                @forelse($offers as $offer)
                    <div class="flex flex-wrap items-center gap-3 py-3 text-sm">
                        <div class="grow min-w-0 basis-48">
                            <strong class="break-words">{{ $offer->name }}</strong>
                            <x-ui.badge variant="mint">{{ $offer->code??'عرض تلقائي' }}</x-ui.badge>
                            <p class="text-xs text-ink-secondary mt-1">{{ $offer->plan??'كل الباقات' }} · {{ $offer->starts_on }} — {{ $offer->ends_on }}</p>
                        </div>
                        <span>{{ $offer->value/100 }} {{ $offer->type==='fixed'?'ر.س':'%' }}</span>
                        <span class="text-xs">{{ $offer->usage_limit?'حد الاستخدام '.$offer->usage_limit:'غير محدود' }}</span>
                        <x-ui.badge variant="neutral">{{ !$offer->enabled?'متوقف':($offer->ends_on<today()->toDateString()?'منتهٍ':($offer->starts_on>today()->toDateString()?'مجدول':'مفعّل')) }}</x-ui.badge>
                        <form method="post" action="{{ route('marketing.toggle',$offer->id) }}">
                            @csrf @method('PUT')
                            <input name="enabled" type="hidden" value="{{ $offer->enabled?0:1 }}">
                            <x-ui.button size="sm" variant="outline" type="submit">{{ $offer->enabled?'إيقاف':'تفعيل' }}</x-ui.button>
                        </form>
                    </div>
                @empty
                    <p class="text-sm text-ink-secondary py-4">لم تُنشأ عروض بعد.</p>
                @endforelse
            </div>
            <x-pages :items="$offers"/>
        </section>
        <section id="extras" class="scroll-mt-20 rounded-card p-5 bg-canvas border border-line">
            <h2 class="ds-section-title">المقررات الإضافية</h2>
            <p class="text-xs text-ink-secondary mt-1 mb-3 leading-6">السعر ثابت حتى نهاية الاشتراك الحالي. لا تظهر المقررات التي ينتهي فصلها قبل الاشتراك. لحذف السعر وإيقاف الإضافة اترك الحقل فارغًا واحفظ.</p>
            <form action="{{ route('marketing.price') }}" method="post" class="flex flex-wrap gap-3 items-end">
                @csrf @method('PUT')
                <label class="min-w-0 basis-64 grow text-xs text-ink-secondary">المقرر والفصل والسعر الحالي
                    <select required name="offering" class="w-full mt-1 bg-canvas h-9 text-sm rounded-control border border-line ds-focus px-2">
                        <option value="">اختر المقرر</option>
                        @foreach($items as $item)<option value="{{ $item->id }}">{{ $item->addon_amount?number_format($item->addon_amount/100,2).' ر.س':'غير متاح' }} · {{ $item->label() }}</option>@endforeach
                    </select>
                </label>
                <div class="w-44"><x-ui.input name="price" type="number" min="1" step="0.01" label="السعر الجديد بالريال" placeholder="مثال: 15.00"/></div>
                <x-ui.button type="submit">حفظ السعر</x-ui.button>
            </form>
        </section>
        <section id="tax" class="scroll-mt-20 rounded-card p-5 bg-canvas border border-line">
            <h2 class="ds-section-title">بيانات المنشأة والضريبة</h2>
            <p class="text-xs text-ink-secondary leading-6 mt-1 mb-4">تنطبق الإعدادات على الطلبات الجديدة فقط. هذه إعدادات داخلية لحساب الضريبة وعرضها. الربط مع هيئة الزكاة والضريبة والجمارك غير مفعّل.</p>
            <form action="{{ route('marketing.tax') }}" method="post" class="grid sm:grid-cols-2 gap-4">
                @csrf @method('PUT')
                <x-ui.input label="اسم المنشأة" name="seller" maxlength="150" placeholder="مثال: مؤسسة معلم الحاسب للتعليم" hint="الاسم الرسمي الظاهر في ترويسة الفواتير." :value="$tax['seller']??''"/>
                <x-ui.input label="العنوان" name="address" maxlength="255" placeholder="مثال: الرياض، حي الملقا" hint="العنوان الوطني أو عنوان المنشأة." :value="$tax['address']??''"/>
                <x-ui.input label="السجل التجاري" name="registration" dir="ltr" maxlength="60" placeholder="1010XXXXXX" hint="رقم السجل التجاري إن وجد (اختياري)." :value="$tax['registration']??''"/>
                <x-ui.input label="الرقم الضريبي" name="vat" dir="ltr" maxlength="50" placeholder="3XXXXXXXXXXXXXX" hint="الرقم الضريبي المكوّن من 15 رقمًا إن وجد." :value="$tax['vat']??''"/>
                <x-ui.input label="نسبة الضريبة (%)" name="rate" type="number" min="0" max="100" step="0.01" placeholder="مثال: 15" hint="النسبة المئوية للضريبة (مثال: 15 أو 0)." :value="isset($tax['rate'])?$tax['rate']/100:''"/>
                <label class="text-xs text-ink-secondary">طريقة احتساب السعر
                    <select name="method" class="ds-focus w-full h-9 mt-1 text-sm rounded-control border border-line px-2 bg-canvas">
                        <option value="inclusive">السعر شامل الضريبة</option>
                        <option value="exclusive" @selected(($tax['method']??'')==='exclusive')>تضاف الضريبة بعد الخصم</option>
                    </select>
                </label>
                <x-ui.input label="ملاحظة أسفل الفاتورة" name="note" maxlength="350" placeholder="مثال: شكرًا لاشتراكك معنا — الفاتورة إلكترونية." hint="ملاحظة اختيارية تظهر في أسفل كل فاتورة." :value="$tax['note']??''"/>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="size-4 accent-brand-saudi" name="enabled" value="1" @checked($tax['enabled']??false)> تفعيل احتساب الضريبة</label>
                <div><x-ui.button type="submit">حفظ بيانات الفاتورة</x-ui.button></div>
            </form>
        </section>
    </div>
</x-platform>
