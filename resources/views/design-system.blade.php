@php
    $brandSwatches = [
        ['name' => 'الأخضر السعودي الأساسي', 'token' => 'bg-brand-saudi',      'hex' => '#006C35', 'text' => 'text-white', 'role' => 'اللون الرسمي المستوحى من العلم السعودي للأزرار والبطاقات النشطة'],
        ['name' => 'الأخضر الملكي الداكن',   'token' => 'bg-brand-saudi-deep', 'hex' => '#004622', 'text' => 'text-white', 'role' => 'للبطاقات الثانوية والتباين العميق في العناوين والتمييز'],
        ['name' => 'الأخضر الفاتح (نعناعي)', 'token' => 'bg-brand-saudi-soft', 'hex' => '#EAF5EE', 'text' => 'text-brand-saudi', 'role' => 'خلفية بطاقات التوصية والتنبيهات الناعمة مع حدود رمادية', 'border' => true],
        ['name' => 'الفحمي الداكن',          'token' => 'bg-brand-obsidian',   'hex' => '#151B18', 'text' => 'text-white', 'role' => 'للبطاقات الداكنة والنصوص الأساسية عالية الوضوح'],
    ];

    $neutralSwatches = [
        ['name' => 'الخلفية الرئيسية', 'token' => 'bg-canvas',         'hex' => '#FFFFFF', 'border' => true],
        ['name' => 'السطح الثانوي',    'token' => 'bg-surface',        'hex' => '#F6F7F8', 'border' => true],
        ['name' => 'سطح الحقول',       'token' => 'bg-surface-subtle', 'hex' => '#EFF1F3', 'border' => true],
        ['name' => 'الحدود الرمادية',  'token' => 'bg-line',           'hex' => '#D8DCE0', 'border' => false],
        ['name' => 'النص الثانوي',     'token' => 'bg-ink-muted',      'hex' => '#6C7570', 'border' => false, 'dark' => true],
        ['name' => 'النص الأساسي',     'token' => 'bg-ink',            'hex' => '#151B18', 'border' => false, 'dark' => true],
    ];

    $demoAvatars = [
        ['name' => 'عبدالله القحطاني', 'initials' => 'عق', 'bg' => 'bg-emerald-100 text-emerald-950'],
        ['name' => 'سارة الدوسري',     'initials' => 'سد', 'bg' => 'bg-teal-100 text-teal-950'],
        ['name' => 'فيصل الغامدي',     'initials' => 'فغ', 'bg' => 'bg-stone-200 text-stone-900'],
    ];

    $sampleLessons = [
        [
            'title'    => 'أساسيات البرمجة بلغة بايثون',
            'subtitle' => 'المتغيرات، الشروط، والحلقات التكرارية للمرحلة الثانوية',
            'teacher'  => 'أ. عبدالله القحطاني',
            'initials' => 'عق',
            'bg'       => 'bg-brand-saudi text-white',
            'duration' => '20 دقيقة',
        ],
        [
            'title'    => 'مقدمة في الأمن السيبراني وحماية البيانات',
            'subtitle' => 'تأمين الحسابات والشبكات وفق المعايير الوطنية',
            'teacher'  => 'أ. سارة الدوسري',
            'initials' => 'سد',
            'bg'       => 'bg-brand-saudi-soft text-brand-saudi border border-brand-saudi-border',
            'duration' => '25 دقيقة',
        ],
        [
            'title'    => 'بناء صفحات الويب باستخدام HTML و CSS',
            'subtitle' => 'تطبيق عملي لتصميم واجهة متجاوبة ونظيفة',
            'teacher'  => 'أ. فيصل الغامدي',
            'initials' => 'فغ',
            'bg'       => 'bg-surface-subtle text-ink border border-line',
            'duration' => '22 دقيقة',
        ],
    ];
@endphp

<x-ui.app-shell title="نظام التصميم" active-nav="overview" dir="rtl">
    {{-- Hero Header (Saudi Flag Green + Crisp White) --}}
    <section id="overview" class="flex flex-col gap-3 rounded-card border border-brand-saudi-deep/30 bg-brand-saudi p-5 text-white lg:flex-row lg:items-center lg:justify-between">
        <div class="max-w-2xl">
            <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">
                نظام تصميم معلم الحاسب
            </h1>
            <p class="mt-1.5 text-xs leading-relaxed text-white/90 sm:text-sm">
                هوية بصرية سعودية مستوحاة من ألوان العلم السعودي (الأخضر الرسمي #006C35 والأبيض النقي) مع حدود رمادية واضحة، وزوايا 5px موحّدة، ومسافات متقاربة مصمّمة لتجربة تعليمية رقمية مرتّبة.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <x-ui.button variant="white" href="#tokens">الألوان والرموز</x-ui.button>
            <x-ui.button variant="deep" href="#components">استعراض المكوّنات</x-ui.button>
        </div>
    </section>

    {{-- Section 1: Color Tokens --}}
    <section id="tokens" class="mt-5">
        <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="ds-section-title">لوحة الألوان السعودية والرموز (Tokens)</h2>
                <p class="text-xs text-ink-muted">اضغط على أي بطاقة لون لنسخ كلاس Tailwind مباشرة.</p>
            </div>
            <x-ui.badge variant="neutral" dir="ltr">resources/css/app.css</x-ui.badge>
        </div>

        {{-- Brand Accents --}}
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($brandSwatches as $swatch)
                <button
                    type="button"
                    data-copy-token="{{ $swatch['token'] }}"
                    class="ds-focus group flex flex-col justify-between rounded-card p-4 text-start transition hover:-translate-y-0.5 cursor-pointer {{ $swatch['token'] }} {{ $swatch['text'] }} {{ !empty($swatch['border']) ? 'border border-line' : 'border border-black/10' }} min-h-32"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold">{{ $swatch['name'] }}</span>
                        <span class="rounded-[5px] bg-black/10 px-2 py-0.5 text-[11px] font-mono" dir="ltr">{{ $swatch['hex'] }}</span>
                    </div>

                    <div class="mt-4">
                        <p class="text-[11px] leading-relaxed opacity-90">{{ $swatch['role'] }}</p>
                        <p class="mt-1.5 font-mono text-[11px] font-medium opacity-95" dir="ltr" data-copy-feedback="{{ $swatch['token'] }}">
                            {{ $swatch['token'] }}
                        </p>
                    </div>
                </button>
            @endforeach
        </div>

        {{-- Neutrals & Gray Borders --}}
        <div class="mt-3 grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ($neutralSwatches as $n)
                <button
                    type="button"
                    data-copy-token="{{ $n['token'] }}"
                    class="ds-focus flex flex-col justify-between rounded-card p-3 text-start transition hover:-translate-y-0.5 cursor-pointer {{ $n['token'] }} {{ !empty($n['border']) ? 'border border-line' : 'border border-black/10' }} {{ !empty($n['dark']) ? 'text-white' : 'text-ink' }} min-h-20"
                >
                    <span class="text-xs font-medium">{{ $n['name'] }}</span>
                    <div class="mt-3" dir="ltr">
                        <p class="font-mono text-[10px] opacity-75">{{ $n['hex'] }}</p>
                        <p class="font-mono text-[11px] font-medium" data-copy-feedback="{{ $n['token'] }}">{{ $n['token'] }}</p>
                    </div>
                </button>
            @endforeach
        </div>
    </section>

    {{-- Section 2: Typography & 5px Geometry --}}
    <section id="typography" class="mt-5 grid grid-cols-1 gap-3 xl:grid-cols-12">
        <x-ui.panel title="مقياس الخطوط (Typography)" class="xl:col-span-7">
            <p class="mb-2.5 text-xs text-ink-muted">
                الخط المعتمد:
                <code class="rounded-[5px] border border-line bg-canvas px-1.5 py-0.5 text-ink" dir="ltr">Changa</code>
                للعربية مع
                <code class="rounded-[5px] border border-line bg-canvas px-1.5 py-0.5 text-ink" dir="ltr">Instrument Sans</code>
                للأرقام والرموز الإنجليزية.
            </p>

            <div class="divide-y divide-line">
                <div class="flex flex-wrap items-baseline justify-between gap-2 py-2">
                    <span class="ds-page-title">مقررات الحاسب والمهارات الرقمية</span>
                    <span class="font-mono text-[11px] text-ink-muted" dir="ltr">.ds-page-title • 21px</span>
                </div>
                <div class="flex flex-wrap items-baseline justify-between gap-2 py-2">
                    <span class="ds-promo-title">الذكاء الاصطناعي وتعلم الآلة</span>
                    <span class="font-mono text-[11px] text-ink-muted" dir="ltr">.ds-promo-title • 19px</span>
                </div>
                <div class="flex flex-wrap items-baseline justify-between gap-2 py-2">
                    <span class="ds-section-title">دروسي القادمة</span>
                    <span class="font-mono text-[11px] text-ink-muted" dir="ltr">.ds-section-title • 15px</span>
                </div>
                <div class="flex flex-wrap items-baseline justify-between gap-2 py-2">
                    <span class="ds-card-title text-ink">أساسيات البرمجة بلغة بايثون للمبتدئين</span>
                    <span class="font-mono text-[11px] text-ink-muted" dir="ltr">.ds-card-title • 14px</span>
                </div>
                <div class="flex flex-wrap items-baseline justify-between gap-2 py-2">
                    <span class="text-xs text-ink-muted">تطبيقات عملية متوافقة مع المناهج السعودية</span>
                    <span class="font-mono text-[11px] text-ink-muted" dir="ltr">text-xs text-ink-muted • 12px</span>
                </div>
            </div>
        </x-ui.panel>

        <x-ui.panel title="زوايا 5px وقواعد الحدود الرمادية" class="xl:col-span-5">
            <div class="grid grid-cols-2 gap-2.5">
                <div class="rounded-card border border-line bg-canvas p-3">
                    <p class="text-xs font-semibold text-ink">البطاقات واللوحات</p>
                    <p class="mt-0.5 font-mono text-[11px] text-ink-muted" dir="ltr">rounded-card (5px)</p>
                </div>
                <div class="rounded-control border border-line bg-canvas p-3">
                    <p class="text-xs font-semibold text-ink">الأزرار والحقول</p>
                    <p class="mt-0.5 font-mono text-[11px] text-ink-muted" dir="ltr">rounded-control (5px)</p>
                </div>
                <div class="rounded-nav border border-line bg-canvas p-3">
                    <p class="text-xs font-semibold text-ink">عناصر السايد بار</p>
                    <p class="mt-0.5 font-mono text-[11px] text-ink-muted" dir="ltr">rounded-nav (5px)</p>
                </div>
                <div class="rounded-badge border border-line bg-canvas p-3">
                    <p class="text-xs font-semibold text-ink">الشارات والفلاتر</p>
                    <p class="mt-0.5 font-mono text-[11px] text-ink-muted" dir="ltr">rounded-badge (5px)</p>
                </div>
            </div>

            <div class="mt-3 rounded-card border border-line bg-canvas p-3 text-xs leading-relaxed text-ink-secondary">
                <p class="font-semibold text-ink">معايير الهوية</p>
                <ul class="mt-1.5 list-disc space-y-1 ps-4">
                    <li>توحيد استدارة الزوايا عند <code class="text-ink" dir="ltr">5px</code> لمظهر رسمي منظّم ودقيق.</li>
                    <li>فصل جميع العناصر بحدود رمادية ناعمة (<code class="text-ink" dir="ltr">border-line #D8DCE0</code>) بدل الظلال.</li>
                    <li>الاعتماد على الأخضر السعودي (<code class="text-ink" dir="ltr">#006C35</code>) والأبيض كلوني الهوية الرئيسيين.</li>
                </ul>
            </div>
        </x-ui.panel>
    </section>

    {{-- Section 3: Interactive Primitives --}}
    <section id="components" class="mt-5 grid grid-cols-1 gap-3 xl:grid-cols-12">
        {{-- Buttons --}}
        <x-ui.panel title="الأزرار (Buttons)" class="xl:col-span-6">
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button variant="saudi">أخضر سعودي</x-ui.button>
                <x-ui.button variant="deep">أخضر داكن</x-ui.button>
                <x-ui.button variant="mint">نعناعي فاتح</x-ui.button>
                <x-ui.button variant="obsidian">فحمي داكن</x-ui.button>
                <x-ui.button variant="outline">بإطار رمادي</x-ui.button>
                <x-ui.button variant="neutral">محايد</x-ui.button>
                <x-ui.button variant="ghost">شفاف</x-ui.button>
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-line pt-3">
                <x-ui.button variant="saudi" size="sm">حجم صغير</x-ui.button>
                <x-ui.button variant="saudi" size="md">حجم متوسط</x-ui.button>
                <x-ui.button variant="deep" size="lg">حجم كبير</x-ui.button>
            </div>
        </x-ui.panel>

        {{-- Badges & Filter Pills --}}
        <x-ui.panel title="الشارات وفلاتر التصنيف" class="xl:col-span-6">
            <p class="mb-1.5 text-xs text-ink-muted">الشارات <code class="text-ink" dir="ltr">&lt;x-ui.badge&gt;</code></p>
            <div class="flex flex-wrap items-center gap-1.5">
                <x-ui.badge variant="saudi">المهارات الرقمية</x-ui.badge>
                <x-ui.badge variant="deep">البرمجة</x-ui.badge>
                <x-ui.badge variant="mint">جديد</x-ui.badge>
                <x-ui.badge variant="obsidian">الأمن السيبراني</x-ui.badge>
                <x-ui.badge variant="neutral">محايد</x-ui.badge>
                <x-ui.badge variant="success">مكتمل</x-ui.badge>
                <x-ui.badge variant="warning">قيد المراجعة</x-ui.badge>
                <x-ui.badge variant="danger">متأخر</x-ui.badge>
            </div>

            <p class="mt-3 mb-1.5 border-t border-line pt-3 text-xs text-ink-muted">أزرار الفلترة <code class="text-ink" dir="ltr">&lt;x-ui.filter-pill&gt;</code></p>
            <div class="flex flex-wrap items-center gap-1.5">
                <x-ui.filter-pill :active="true">جميع المقررات</x-ui.filter-pill>
                <x-ui.filter-pill>البرمجة</x-ui.filter-pill>
                <x-ui.filter-pill>الشبكات</x-ui.filter-pill>
                <x-ui.filter-pill>الأمن السيبراني</x-ui.filter-pill>
                <x-ui.filter-pill>الذكاء الاصطناعي</x-ui.filter-pill>
            </div>
        </x-ui.panel>

        {{-- Form Controls --}}
        <x-ui.panel title="حقول الإدخال والبحث" class="xl:col-span-6">
            <div class="space-y-3">
                <div>
                    <p class="mb-1 text-xs font-medium text-ink-secondary">شريط البحث <code class="text-ink" dir="ltr">&lt;x-ui.search-input&gt;</code></p>
                    <x-ui.search-input placeholder="ابحث عن مقرر أو درس أو معلم..." />
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <x-ui.input label="اسم المقرر" placeholder="مثال: أساسيات لغة بايثون" hint="يظهر في بطاقة المقرر للطلاب." />
                    <x-ui.input label="الرمز التعريفي" value="رمز غير صالح!" error="يُسمح بالحروف الإنجليزية والأرقام فقط." />
                </div>
            </div>
        </x-ui.panel>

        {{-- Progress Bars & Avatar Stacks --}}
        <x-ui.panel title="أشرطة التقدّم ومجموعات الطلاب" class="xl:col-span-6">
            <div class="space-y-3">
                <x-ui.progress-bar :value="18" :max="24" label="أساسيات البرمجة بلغة بايثون" meta="18/24 درس" tone="saudi" />
                <x-ui.progress-bar :value="15" :max="30" label="الأمن السيبراني وحماية البيانات" meta="15/30 درس" tone="deep" />
                <x-ui.progress-bar :value="20" :max="22" label="تصميم مواقع الويب المتجاوبة" meta="20/22 درس" tone="obsidian" />
            </div>

            <div class="mt-3.5 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-3">
                <div>
                    <p class="mb-1 text-xs text-ink-muted">مجموعة الصور <code class="text-ink" dir="ltr">&lt;x-ui.avatar-stack&gt;</code></p>
                    <x-ui.avatar-stack :items="$demoAvatars" extra="+110" ring="ring-surface" />
                </div>
                <x-ui.avatar-stack :items="$demoAvatars" extra="+25" ring="ring-surface" size="lg" />
            </div>
        </x-ui.panel>
    </section>

    {{-- Section 4: Card Variants & Table Panel Showcase --}}
    <section id="cards" class="mt-5">
        <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
            <h2 class="ds-section-title">البطاقات التعليمية وبطاقة التوصية</h2>
            <span class="font-mono text-[11px] text-ink-muted" dir="ltr">&lt;x-ui.course-card&gt; • &lt;x-ui.promo-card&gt;</span>
        </div>

        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
            <x-ui.course-card
                variant="saudi"
                category="البرمجة"
                title="أساسيات البرمجة بلغة بايثون للثانوية"
                :completed="8"
                :total="24"
                :avatars="$demoAvatars"
                extra-count="+110"
            />
            <x-ui.course-card
                variant="deep"
                category="الشبكات"
                title="مبادئ الشبكات السحابية وقواعد البيانات"
                :completed="15"
                :total="30"
                :avatars="$demoAvatars"
                extra-count="+86"
            />
            <x-ui.course-card
                variant="obsidian"
                category="الويب"
                title="تصميم وتطوير مواقع الويب الحديثة"
                :completed="18"
                :total="22"
                :bookmarked="false"
                :avatars="$demoAvatars"
                extra-count="+25"
            />
            <x-ui.promo-card
                eyebrow="مسار جديد يوافق اهتماماتك"
                category="الأمن السيبراني"
                title="الأمن السيبراني والذكاء الاصطناعي"
                social-label="يتعلّمون الآن"
                :avatars="$demoAvatars"
                extra-count="+100"
                cta-label="عرض التفاصيل"
            />
        </div>

        {{-- Sample List/Table Panel Pattern --}}
        <div class="mt-3">
            <x-ui.panel title="نمط لوحة الجداول والدروس (Panel Table)" action-label="عرض الكل" action-href="#cards">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[520px] border-collapse text-start">
                        <thead>
                            <tr class="border-b border-line text-xs font-medium text-ink-muted">
                                <th class="pb-2 text-start font-medium">الدرس</th>
                                <th class="pb-2 text-start font-medium">المعلّم</th>
                                <th class="pb-2 text-end font-medium">المدة</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($sampleLessons as $lesson)
                                <tr class="transition-colors hover:bg-canvas/70">
                                    <td class="py-2.5 pe-4">
                                        <p class="text-sm font-medium text-ink">{{ $lesson['title'] }}</p>
                                        <p class="mt-0.5 text-xs text-ink-muted">{{ $lesson['subtitle'] }}</p>
                                    </td>
                                    <td class="py-2.5 pe-4">
                                        <div class="flex items-center gap-2">
                                            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-[5px] text-[11px] font-semibold {{ $lesson['bg'] }}">
                                                {{ $lesson['initials'] }}
                                            </span>
                                            <span class="text-xs font-medium text-ink">{{ $lesson['teacher'] }}</span>
                                        </div>
                                    </td>
                                    <td class="py-2.5 text-end text-xs font-medium text-ink tabular-nums">
                                        {{ $lesson['duration'] }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-ui.panel>
        </div>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-copy-token]').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const token = btn.dataset.copyToken;
                    try {
                        await navigator.clipboard.writeText(token);
                        const label = btn.querySelector('[data-copy-feedback]');
                        if (label) {
                            label.textContent = 'تم النسخ!';
                            setTimeout(() => { label.textContent = token; }, 1200);
                        }
                    } catch (_) {}
                });
            });
        });
    </script>
</x-ui.app-shell>
