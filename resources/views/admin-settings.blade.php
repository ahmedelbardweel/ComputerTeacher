<x-platform title="إعدادات المنصة">
    <div class="mb-4 flex flex-wrap gap-2">
        @can('manage-messages')
            <x-ui.button variant="outline" size="sm" :href="route('messages.index')">إعدادات البريد والرسائل</x-ui.button>
        @endcan
        @can('owner')
            <x-ui.button variant="outline" size="sm" :href="route('backups.index')">النسخ الاحتياطي</x-ui.button>
        @endcan
        <x-ui.button variant="saudi" size="sm" :href="route('visitor.preview')">
            <x-icon name="eye"/> معاينة الصفحة الرئيسية
        </x-ui.button>
    </div>

    {{-- ================= LANDING PAGE SECTIONS & COPY MANAGER ================= --}}
    <form method="post" action="{{ route('site.landing') }}" data-turbo="false" class="mb-6 rounded-card border border-line bg-canvas p-5">
        @csrf
        @method('PUT')

        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-line pb-4">
            <div>
                <h2 class="ds-section-title">التحكم في أقسام ونصوص الصفحة الرئيسية</h2>
                <p class="mt-0.5 text-xs text-ink-muted">تحكّم في إظهار أو إخفاء كل قسم وتعديل جميع العناوين والنصوص والأسئلة الشائعة مباشرة.</p>
            </div>
            <x-ui.button type="submit" variant="saudi" size="sm">حفظ تعديلات الصفحة الرئيسية</x-ui.button>
        </div>

        <div class="space-y-2.5">
            {{-- 1. Hero Section --}}
            <details class="group rounded-card border border-line bg-surface/40 px-4 py-3" open>
                <summary class="flex cursor-pointer list-none items-center justify-between gap-2 text-sm font-bold text-ink [&::-webkit-details-marker]:hidden">
                    <span class="flex items-center gap-2">
                        <span class="text-brand-saudi [&_svg]:size-4"><x-icon name="admin"/></span>
                        <span>1. قسم الهيرو (الواجهة الرئيسية)</span>
                    </span>
                    <x-ui.badge variant="saudi">رئيسي</x-ui.badge>
                </summary>
                <div class="mt-3.5 grid gap-3.5 border-t border-line pt-3.5 sm:grid-cols-2">
                    <x-ui.input label="العنوان الرئيسي" name="hero_title" required maxlength="120" :value="old('hero_title', $landing['hero_title'])" placeholder="مثال: إدارة محتوى المعلمين"/>
                    <x-ui.input label="نص الزر الرئيسي" name="hero_cta" required maxlength="60" :value="old('hero_cta', $landing['hero_cta'])" placeholder="مثال: إنشاء حساب معلم"/>
                    <label class="text-xs font-semibold text-ink sm:col-span-2">
                        الوصف أسفل العنوان
                        <textarea name="hero_subtitle" rows="2" required maxlength="500" placeholder="وصف مختصر يوضح فكرة المنصة..." class="ds-focus mt-1.5 block w-full rounded-control border border-line bg-canvas p-3 text-sm text-ink">{{ old('hero_subtitle', $landing['hero_subtitle']) }}</textarea>
                    </label>
                    <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink sm:col-span-2">
                        <input type="checkbox" name="hero_show_stats" value="1" class="size-4 accent-brand-saudi" @checked(old('hero_show_stats', $landing['hero_show_stats']))>
                        إظهار بطاقات الإحصائيات الثلاث أسفل الأزرار
                    </label>
                </div>
            </details>

            {{-- 2. Plans Section --}}
            <details class="group rounded-card border border-line bg-surface/40 px-4 py-3">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-2 text-sm font-bold text-ink [&::-webkit-details-marker]:hidden">
                    <span class="flex items-center gap-2">
                        <span class="text-brand-saudi [&_svg]:size-4"><x-icon name="plans.index"/></span>
                        <span>2. قسم الاشتراكات والباقات</span>
                    </span>
                    <x-ui.badge :variant="$landing['show_plans'] ? 'saudi' : 'warning'">{{ $landing['show_plans'] ? 'ظاهر' : 'مخفي' }}</x-ui.badge>
                </summary>
                <div class="mt-3.5 grid gap-3.5 border-t border-line pt-3.5 sm:grid-cols-2">
                    <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink sm:col-span-2">
                        <input type="checkbox" name="show_plans" value="1" class="size-4 accent-brand-saudi" @checked(old('show_plans', $landing['show_plans']))>
                        إظهار قسم الاشتراكات والباقات في الصفحة الرئيسية
                    </label>
                    <x-ui.input label="عنوان القسم" name="plans_title" required maxlength="120" :value="old('plans_title', $landing['plans_title'])"/>
                    <x-ui.input label="وصف القسم" name="plans_subtitle" maxlength="300" :value="old('plans_subtitle', $landing['plans_subtitle'])"/>
                </div>
            </details>

            {{-- 3. Services Section --}}
            <details class="group rounded-card border border-line bg-surface/40 px-4 py-3">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-2 text-sm font-bold text-ink [&::-webkit-details-marker]:hidden">
                    <span class="flex items-center gap-2">
                        <span class="text-brand-saudi [&_svg]:size-4"><x-icon name="toolbox"/></span>
                        <span>3. قسم الخدمات</span>
                    </span>
                    <x-ui.badge :variant="$landing['show_services'] ? 'saudi' : 'warning'">{{ $landing['show_services'] ? 'ظاهر' : 'مخفي' }}</x-ui.badge>
                </summary>
                <div class="mt-3.5 grid gap-3.5 border-t border-line pt-3.5 sm:grid-cols-2">
                    <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink sm:col-span-2">
                        <input type="checkbox" name="show_services" value="1" class="size-4 accent-brand-saudi" @checked(old('show_services', $landing['show_services']))>
                        إظهار قسم الخدمات في الصفحة الرئيسية
                    </label>
                    <x-ui.input label="عنوان القسم" name="services_title" required maxlength="120" :value="old('services_title', $landing['services_title'])"/>
                    <x-ui.input label="وصف القسم" name="services_subtitle" maxlength="300" :value="old('services_subtitle', $landing['services_subtitle'])"/>
                </div>
            </details>

            {{-- 4. About Us Section --}}
            <details class="group rounded-card border border-line bg-surface/40 px-4 py-3">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-2 text-sm font-bold text-ink [&::-webkit-details-marker]:hidden">
                    <span class="flex items-center gap-2">
                        <span class="text-brand-saudi [&_svg]:size-4"><x-icon name="stages"/></span>
                        <span>4. قسم من نحن</span>
                    </span>
                    <x-ui.badge :variant="$landing['show_about'] ? 'saudi' : 'warning'">{{ $landing['show_about'] ? 'ظاهر' : 'مخفي' }}</x-ui.badge>
                </summary>
                <div class="mt-3.5 grid gap-3.5 border-t border-line pt-3.5 sm:grid-cols-2">
                    <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink sm:col-span-2">
                        <input type="checkbox" name="show_about" value="1" class="size-4 accent-brand-saudi" @checked(old('show_about', $landing['show_about']))>
                        إظهار قسم «من نحن» في الصفحة الرئيسية
                    </label>
                    <div class="sm:col-span-2">
                        <x-ui.input label="عنوان القسم" name="about_title" required maxlength="120" :value="old('about_title', $landing['about_title'])"/>
                    </div>
                    <label class="text-xs font-semibold text-ink sm:col-span-2">
                        الفقرة التعريفية الأولى
                        <textarea name="about_p1" rows="3" maxlength="1200" class="ds-focus mt-1.5 block w-full rounded-control border border-line bg-canvas p-3 text-sm text-ink">{{ old('about_p1', $landing['about_p1']) }}</textarea>
                    </label>
                    <label class="text-xs font-semibold text-ink sm:col-span-2">
                        الفقرة التعريفية الثانية
                        <textarea name="about_p2" rows="2" maxlength="1200" class="ds-focus mt-1.5 block w-full rounded-control border border-line bg-canvas p-3 text-sm text-ink">{{ old('about_p2', $landing['about_p2']) }}</textarea>
                    </label>

                    @foreach([
                        ['vision', 'البطاقة الأولى (رؤيتنا)'],
                        ['mission', 'البطاقة الثانية (رسالتنا)'],
                        ['quality', 'البطاقة الثالثة (الجودة والتنظيم)'],
                        ['support', 'البطاقة الرابعة (دعم متواصل)'],
                    ] as [$pillarKey, $pillarLabel])
                        <div class="rounded-control border border-line bg-canvas p-3 space-y-2">
                            <p class="text-[11px] font-bold text-brand-saudi">{{ $pillarLabel }}</p>
                            <x-ui.input label="العنوان" name="about_{{ $pillarKey }}_title" maxlength="80" :value="old('about_'.$pillarKey.'_title', $landing['about_'.$pillarKey.'_title'])"/>
                            <x-ui.input label="النص" name="about_{{ $pillarKey }}_body" maxlength="300" :value="old('about_'.$pillarKey.'_body', $landing['about_'.$pillarKey.'_body'])"/>
                        </div>
                    @endforeach
                </div>
            </details>

            {{-- 5. News Section --}}
            <details class="group rounded-card border border-line bg-surface/40 px-4 py-3">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-2 text-sm font-bold text-ink [&::-webkit-details-marker]:hidden">
                    <span class="flex items-center gap-2">
                        <span class="text-brand-saudi [&_svg]:size-4"><x-icon name="news"/></span>
                        <span>5. قسم أخبار الموقع</span>
                    </span>
                    <x-ui.badge :variant="$landing['show_news'] ? 'saudi' : 'warning'">{{ $landing['show_news'] ? 'ظاهر' : 'مخفي' }}</x-ui.badge>
                </summary>
                <div class="mt-3.5 grid gap-3.5 border-t border-line pt-3.5 sm:grid-cols-2">
                    <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink sm:col-span-2">
                        <input type="checkbox" name="show_news" value="1" class="size-4 accent-brand-saudi" @checked(old('show_news', $landing['show_news']))>
                        إظهار قسم أخبار الموقع في الصفحة الرئيسية
                    </label>
                    <x-ui.input label="عنوان القسم" name="news_title" required maxlength="120" :value="old('news_title', $landing['news_title'])"/>
                    <x-ui.input label="وصف القسم" name="news_subtitle" maxlength="300" :value="old('news_subtitle', $landing['news_subtitle'])"/>
                </div>
            </details>

            {{-- 6. Customer Reviews Section --}}
            <details class="group rounded-card border border-line bg-surface/40 px-4 py-3">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-2 text-sm font-bold text-ink [&::-webkit-details-marker]:hidden">
                    <span class="flex items-center gap-2">
                        <span class="text-brand-saudi [&_svg]:size-4"><x-icon name="teacher.favorites"/></span>
                        <span>6. قسم آراء العملاء</span>
                    </span>
                    <x-ui.badge :variant="$landing['show_reviews'] ? 'saudi' : 'warning'">{{ $landing['show_reviews'] ? 'ظاهر' : 'مخفي' }}</x-ui.badge>
                </summary>
                <div class="mt-3.5 grid gap-3.5 border-t border-line pt-3.5 sm:grid-cols-2">
                    <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink sm:col-span-2">
                        <input type="checkbox" name="show_reviews" value="1" class="size-4 accent-brand-saudi" @checked(old('show_reviews', $landing['show_reviews']))>
                        إظهار قسم آراء العملاء في الصفحة الرئيسية
                    </label>
                    <x-ui.input label="عنوان القسم" name="reviews_title" required maxlength="120" :value="old('reviews_title', $landing['reviews_title'])"/>
                    <x-ui.input label="وصف القسم" name="reviews_subtitle" maxlength="300" :value="old('reviews_subtitle', $landing['reviews_subtitle'])"/>
                </div>
            </details>

            {{-- 7. FAQ Section --}}
            <details class="group rounded-card border border-line bg-surface/40 px-4 py-3">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-2 text-sm font-bold text-ink [&::-webkit-details-marker]:hidden">
                    <span class="flex items-center gap-2">
                        <span class="text-brand-saudi [&_svg]:size-4"><x-icon name="admin.support.index"/></span>
                        <span>7. قسم الأسئلة الشائعة</span>
                    </span>
                    <x-ui.badge :variant="$landing['show_faq'] ? 'saudi' : 'warning'">{{ $landing['show_faq'] ? 'ظاهر' : 'مخفي' }}</x-ui.badge>
                </summary>
                <div class="mt-3.5 grid gap-3.5 border-t border-line pt-3.5 sm:grid-cols-2">
                    <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink sm:col-span-2">
                        <input type="checkbox" name="show_faq" value="1" class="size-4 accent-brand-saudi" @checked(old('show_faq', $landing['show_faq']))>
                        إظهار قسم الأسئلة الشائعة في الصفحة الرئيسية
                    </label>
                    <x-ui.input label="عنوان القسم" name="faq_title" required maxlength="120" :value="old('faq_title', $landing['faq_title'])"/>
                    <x-ui.input label="وصف القسم" name="faq_subtitle" maxlength="300" :value="old('faq_subtitle', $landing['faq_subtitle'])"/>

                    <div class="sm:col-span-2 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-ink">الأسئلة والأجوبة (اترك أي سؤال فارغًا لحذفه)</span>
                            <button type="button" id="add-faq-row" class="ds-focus cursor-pointer rounded-control border border-line bg-canvas px-2.5 py-1 text-xs font-bold text-brand-saudi hover:border-line-strong">+ إضافة سؤال</button>
                        </div>
                        <div id="faq-editor-list" class="space-y-2.5">
                            @foreach(($landing['faq_items'] ?? []) as $faqItem)
                                <div class="grid gap-2 rounded-control border border-line bg-canvas p-3">
                                    <input type="text" name="faq_q[]" maxlength="250" value="{{ $faqItem['q'] ?? '' }}" placeholder="اكتب السؤال..." class="ds-focus h-9 w-full rounded-control border border-line bg-surface px-3 text-xs font-bold text-ink">
                                    <textarea name="faq_a[]" rows="2" maxlength="1200" placeholder="اكتب الإجابة..." class="ds-focus w-full rounded-control border border-line bg-surface p-2.5 text-xs text-ink">{{ $faqItem['a'] ?? '' }}</textarea>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </details>

            {{-- 8. Contact Section --}}
            <details class="group rounded-card border border-line bg-surface/40 px-4 py-3">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-2 text-sm font-bold text-ink [&::-webkit-details-marker]:hidden">
                    <span class="flex items-center gap-2">
                        <span class="text-brand-saudi [&_svg]:size-4"><x-icon name="messages.index"/></span>
                        <span>8. قسم تواصل معنا</span>
                    </span>
                    <x-ui.badge :variant="$landing['show_contact'] ? 'saudi' : 'warning'">{{ $landing['show_contact'] ? 'ظاهر' : 'مخفي' }}</x-ui.badge>
                </summary>
                <div class="mt-3.5 grid gap-3.5 border-t border-line pt-3.5 sm:grid-cols-2">
                    <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink sm:col-span-2">
                        <input type="checkbox" name="show_contact" value="1" class="size-4 accent-brand-saudi" @checked(old('show_contact', $landing['show_contact']))>
                        إظهار قسم «تواصل معنا» في الصفحة الرئيسية
                    </label>
                    <x-ui.input label="عنوان القسم" name="contact_title" required maxlength="120" :value="old('contact_title', $landing['contact_title'])"/>
                    <x-ui.input label="وصف القسم" name="contact_subtitle" maxlength="300" :value="old('contact_subtitle', $landing['contact_subtitle'])"/>
                </div>
            </details>

            {{-- 9. Footer Copy --}}
            <details class="group rounded-card border border-line bg-surface/40 px-4 py-3">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-2 text-sm font-bold text-ink [&::-webkit-details-marker]:hidden">
                    <span class="flex items-center gap-2">
                        <span class="text-brand-saudi [&_svg]:size-4"><x-icon name="files"/></span>
                        <span>9. نصوص الفوتر (أسفل الصفحة)</span>
                    </span>
                    <x-ui.badge variant="mint">فوتر</x-ui.badge>
                </summary>
                <div class="mt-3.5 grid gap-3.5 border-t border-line pt-3.5">
                    <label class="text-xs font-semibold text-ink">
                        النبذة التعريفية في الفوتر
                        <textarea name="footer_description" rows="2" maxlength="400" class="ds-focus mt-1.5 block w-full rounded-control border border-line bg-canvas p-3 text-sm text-ink">{{ old('footer_description', $landing['footer_description']) }}</textarea>
                    </label>
                    <x-ui.input label="العبارة المختصرة في الشريط السفلي" name="footer_tagline" maxlength="120" :value="old('footer_tagline', $landing['footer_tagline'])"/>
                </div>
            </details>
        </div>

        <div class="mt-4 flex justify-end border-t border-line pt-4">
            <x-ui.button type="submit" variant="saudi">حفظ تعديلات الصفحة الرئيسية</x-ui.button>
        </div>
    </form>

    {{-- ================= BRANDING, CONTACT, MAINTENANCE & POLICIES ================= --}}
    <div class="grid items-start gap-4 xl:grid-cols-2">
        <form method="post" data-turbo="false" action="{{ route('site.save') }}" enctype="multipart/form-data" class="space-y-4 rounded-card border border-line bg-canvas p-5">
            @csrf @method('PUT')
            <h2 class="ds-section-title">هوية المنصة</h2>
            <x-ui.input label="اسم المنصة" name="name" required maxlength="60" :value="old('name',$site['name'])" placeholder="مثال: معلم الحاسب" hint="يظهر في عنوان المتصفح، الشريط الجانبي، ورسائل البريد."/>
            <label class="block text-sm">شعار جديد · PNG أو JPG أو WEBP حتى 2 ميجابايت
                <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp" class="mt-2 block w-full text-xs file:rounded-control file:bg-brand-saudi-soft file:p-2"/>
            </label>
            @if($site['logo'])<label class="text-sm"><input type="checkbox" name="remove_logo" value="1"> استعادة الشعار الأصلي</label>@endif
            <div class="grid grid-cols-2 gap-3">
                @foreach(['accent'=>'اللون الرئيسي','deep'=>'اللون الداكن'] as $key=>$label)
                    <label class="block text-xs">{{ $label }}<input name="{{ $key }}" type="color" value="{{ $site[$key] }}" class="mt-2 block h-10 w-full rounded-control border border-line bg-canvas"></label>
                @endforeach
            </div>
            <h2 class="ds-section-title border-t border-line pt-4">بيانات التواصل</h2>
            <x-ui.input label="البريد العام" type="email" name="email" dir="ltr" :value="old('email',$site['email'])" placeholder="support@example.com" hint="بريد التواصل الظاهر للزوار في الصفحة الرئيسية."/>
            <x-ui.input label="هاتف التواصل" name="phone" dir="ltr" :value="old('phone',$site['phone'])" placeholder="05XXXXXXXX" hint="رقم هاتف التواصل العام الظاهر للزوار (اختياري)."/>
            <x-ui.input label="واتساب مع رمز الدولة" name="whatsapp" dir="ltr" placeholder="+9665XXXXXXXX" hint="رقم واتساب دولي لتفعيل زر المحادثة المباشرة." :value="old('whatsapp',$site['whatsapp'])"/>
            <x-ui.input label="نص الرسالة عند فتح واتساب" maxlength="300" name="greeting" :value="old('greeting',$site['greeting'])" placeholder="مثال: السلام عليكم، أرغب بالاستفسار عن باقات المنصة" hint="الرسالة التمهيدية الجاهزة التي تظهر للزائر عند فتح واتساب."/>
            <h2 class="ds-section-title border-t border-line pt-4">العينات المجانية قبل التسجيل</h2>
            <p class="text-xs text-ink-secondary">اختر حتى 40 ملفًا مجانيًا للنشر العام. الملفات غير المحددة تظل داخل حساب المعلم.</p>
            <div class="max-h-60 divide-y divide-line overflow-auto">
                @forelse($files as $file)
                    <label class="flex gap-2 py-2 text-sm"><input class="accent-brand-saudi" type="checkbox" name="samples[]" value="{{ $file->id }}" @checked(in_array($file->id,$site['samples']))>{{ $file->course->name }} · {{ $file->name }}</label>
                @empty<p class="text-xs">لا توجد ملفات مجانية منشورة في المكتبة.</p>@endforelse
            </div>
            <x-ui.button type="submit">حفظ إعدادات الموقع</x-ui.button>
        </form>
        <div class="space-y-4">
            <form method="post" action="{{ route('site.maintenance') }}" data-turbo="false" class="space-y-4 rounded-card border border-line bg-canvas p-5">
                @csrf @method('PUT')
                <h2 class="ds-section-title">وضع الصيانة</h2>
                <x-ui.input label="الرسالة المعروضة" name="message" required maxlength="300" :value="$site['message']" placeholder="مثال: نقوم حاليًا بتحديثات سريعة وسنعود خلال دقائق." hint="النص الذي يظهر للزوار والمعلمين عند تفعيل وضع الصيانة."/>
                <p class="text-xs text-ink-secondary">يتوقف وصول الزوار والمعلمين مؤقتًا. يمكن للإدارة الدخول عبر صفحة تسجيل الدخول.</p>
                <input type="hidden" name="maintenance" value="{{ $site['maintenance']?0:1 }}">
                <x-ui.button type="submit" :variant="$site['maintenance']?'saudi':'outline'">{{ $site['maintenance']?'إنهاء الصيانة وفتح الموقع':'تشغيل وضع الصيانة' }}</x-ui.button>
            </form>
            <section class="rounded-card border border-line bg-canvas p-5">
                <h2 class="ds-section-title mb-2">سياسات الموقع</h2>
                <p class="mb-3 text-xs text-ink-secondary">لا تظهر المسودة للزوار حتى تعتمدها وتنشرها.</p>
                @foreach(App\Services\SiteOptions::POLICIES as $page=>$label)
                    <details class="border-t border-line py-4">
                        <summary class="cursor-pointer text-sm">{{ $label }} <x-ui.badge class="ms-2" variant="neutral">{{ isset($site['published'][$page])?'منشورة':'غير منشورة' }}</x-ui.badge></summary>
                        <form class="mt-3 space-y-3" method="post" data-turbo="false" action="{{ route('site.policy',$page) }}">
                            @csrf @method('PUT')
                            <textarea name="text" rows="10" maxlength="30000" aria-label="{{ $label }}" placeholder="اكتب نص {{ $label }} هنا بوضوح..." class="w-full rounded-control border border-line p-3 text-sm leading-7 placeholder:text-ink-muted">{{ $site['drafts'][$page]??'' }}</textarea>
                            <div class="flex flex-wrap gap-2">
                                <x-ui.button type="submit" variant="outline" name="action" value="draft">حفظ مسودة</x-ui.button>
                                <x-ui.button type="submit" name="action" value="publish">اعتماد ونشر</x-ui.button>
                                @if(isset($site['published'][$page]))<x-ui.button type="submit" variant="ghost" name="action" value="withdraw">إلغاء النشر</x-ui.button>@endif
                            </div>
                        </form>
                    </details>
                @endforeach
            </section>
        </div>
    </div>

    <script>
        (() => {
            const btn = document.getElementById('add-faq-row');
            const list = document.getElementById('faq-editor-list');
            if (!btn || !list) return;
            btn.addEventListener('click', () => {
                if (list.children.length >= 15) return;
                const row = document.createElement('div');
                row.className = 'grid gap-2 rounded-control border border-line bg-canvas p-3';
                row.innerHTML = `
                    <input type="text" name="faq_q[]" maxlength="250" placeholder="اكتب السؤال..." class="ds-focus h-9 w-full rounded-control border border-line bg-surface px-3 text-xs font-bold text-ink">
                    <textarea name="faq_a[]" rows="2" maxlength="1200" placeholder="اكتب الإجابة..." class="ds-focus w-full rounded-control border border-line bg-surface p-2.5 text-xs text-ink"></textarea>
                `;
                list.appendChild(row);
            });
        })();
    </script>
</x-platform>
