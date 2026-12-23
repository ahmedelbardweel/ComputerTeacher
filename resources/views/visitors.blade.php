@php
    $home = request()->routeIs('visitor.preview') ? route('visitor.preview') : route('home');
    $whatsapp = App\Services\SiteOptions::whatsapp($site);
    $landing = App\Services\SiteOptions::landing($site);
    $hasNews = ! empty($newsPosts);
    $hasReviews = ! empty($testimonials);
    $navLinks = array_filter([
        'plans' => ! empty($landing['show_plans']) ? $landing['plans_title'] : null,
        'services' => ! empty($landing['show_services']) ? $landing['services_title'] : null,
        'about' => ! empty($landing['show_about']) ? $landing['about_title'] : null,
        'news' => (! empty($landing['show_news']) && $hasNews) ? 'الأخبار' : null,
        'reviews' => ! empty($landing['show_reviews']) ? $landing['reviews_title'] : null,
        'faq' => ! empty($landing['show_faq']) ? $landing['faq_title'] : null,
        'contact' => ! empty($landing['show_contact']) ? $landing['contact_title'] : null,
    ]);
    $metaTitle = ($title ?? $landing['hero_title']).' | '.$site['name'];
    $metaDesc = isset($post)
        ? ($post->excerpt ?: Str::limit(strip_tags($post->body), 160))
        : Str::limit($landing['hero_subtitle'], 160);
    $canonicalUrl = url()->current();
    $ogImage = isset($post) && $post->cover_path
        ? route('news.cover', $post->id)
        : asset('images/saudi-hero-wide.webp');
    $orgSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'EducationalOrganization',
        'name' => $site['name'],
        'url' => route('home'),
        'logo' => $site['logo'] ? route('site.logo') : asset('images/logo.png'),
        'description' => $metaDesc,
    ];
    $faqSchema = (! isset($page) && ! empty($landing['show_faq']) && ! empty($landing['faq_items'])) ? [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn (array $item): array => [
            '@type' => 'Question',
            'name' => $item['q'] ?? '',
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['a'] ?? ''],
        ], $landing['faq_items']),
    ] : null;
@endphp
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ $metaDesc }}">
    <meta name="robots" content="{{ request()->routeIs('visitor.preview') ? 'noindex, nofollow' : 'index, follow' }}">
    <meta name="theme-color" content="{{ $site['accent'] }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta property="og:locale" content="ar_SA">
    <meta property="og:type" content="{{ isset($post) ? 'article' : 'website' }}">
    <meta property="og:site_name" content="{{ $site['name'] }}">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDesc }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $metaTitle }}">
    <meta name="twitter:description" content="{{ $metaDesc }}">
    <meta name="twitter:image" content="{{ $ogImage }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @unless(isset($page))
        <link rel="preload" as="image" href="{{ asset('images/saudi-hero-wide.webp') }}" type="image/webp" fetchpriority="high">
    @endunless
    <script type="application/ld+json">{!! json_encode($orgSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    @if($faqSchema)
        <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    @endif
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-brand :site="$site"/>
</head>
<body id="top" class="bg-canvas text-ink min-h-dvh">
<x-site-notice :site="$site"/>

{{-- Full-Width Dark-Gradient-Fade Navbar over Full-Screen Hero (No Blur) --}}
<header
    id="landing-navbar"
    @class([
        'z-30 w-full print:hidden transition-colors duration-300',
        'fixed inset-x-0 top-0 bg-gradient-to-b from-black/75 via-black/40 to-transparent text-white' => ! isset($page),
        'sticky top-0 bg-[#101613] text-white' => isset($page),
    ])
>
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-5">
        <a href="{{ $home }}" class="ds-focus flex shrink-0 items-center gap-2.5 rounded-[5px]">
            <img src="{{ $site['logo'] ? route('site.logo') : asset('images/logo.png') }}" alt="{{ $site['name'] }}" class="h-8 w-auto shrink-0 object-contain">
            <span class="text-sm font-bold tracking-tight text-white">{{ $site['name'] }}</span>
        </a>

        <nav class="hidden lg:flex items-center gap-1.5 text-sm font-semibold text-white/95" aria-label="روابط الموقع">
            <a href="{{ route('public.library') }}" class="ds-focus shrink-0 px-2 py-1 font-bold text-white hover:underline">مكتبة الطلاب</a>
            @foreach($navLinks as $key => $label)
                <a
                    href="{{ $home }}#{{ $key }}"
                    class="ds-focus rounded-control px-3.5 py-1.5 transition-colors hover:bg-white/12 hover:text-white"
                >
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        <div class="flex items-center gap-2 shrink-0">
            @auth
                <x-ui.button variant="saudi" size="sm" :href="route('home')">لوحتي <x-icon name="arrow"/></x-ui.button>
            @else
                <a href="{{ route('login') }}" class="ds-focus inline-flex h-8.5 items-center justify-center rounded-control bg-black/30 px-3.5 text-xs font-bold text-white transition-colors hover:bg-black/50">
                    تسجيل الدخول
                </a>
                @if(! empty($installed))
                    <x-ui.button variant="saudi" size="sm" :href="route('register')">إنشاء حساب</x-ui.button>
                @endif
            @endauth
        </div>
    </div>

    {{-- Mobile Quick Scroll Links --}}
    @unless(isset($page))
        <nav class="flex lg:hidden items-center gap-1.5 overflow-x-auto no-scrollbar bg-black/55 px-4 py-1.5 text-xs font-semibold text-white/90" aria-label="روابط الجوال">
            <a href="{{ route('public.library') }}" class="ds-focus shrink-0 px-2 py-1 font-bold text-white hover:underline">مكتبة الطلاب</a>
            @foreach($navLinks as $key => $label)
                <a href="{{ $home }}#{{ $key }}" class="shrink-0 rounded-control px-2.5 py-1 transition-colors hover:bg-white/15 hover:text-white">
                    {{ $label }}
                </a>
            @endforeach
        </nav>
    @endunless
</header>

@isset($page)
    <main @class(['mx-auto px-5 py-10 min-h-[65vh]', 'max-w-6xl'=>$page==='library','max-w-3xl'=>$page!=='library'])>
        <a class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-saudi hover:underline print:hidden" href="{{ $home }}">
            <span class="rotate-180"><x-icon name="arrow"/></span> العودة للرئيسية
        </a>

        @if($page === 'library')
            @include('library.public')
        @elseif($page === 'news' && isset($post))
            <article class="mt-5 overflow-hidden rounded-card border border-line bg-canvas">
                @if($post->cover_path)
                    <div class="max-h-80 w-full overflow-hidden border-b border-line bg-surface">
                        <img src="{{ route('news.cover', $post) }}" alt="{{ $post->title }}" class="h-full w-full object-cover">
                    </div>
                @endif
                <div class="p-6 sm:p-8">
                    <div class="mb-3 flex flex-wrap items-center gap-2 text-xs">
                        @if($post->is_pinned)
                            <x-ui.badge variant="saudi">مثبّت</x-ui.badge>
                        @endif
                        @if($post->category)
                            <x-ui.badge variant="mint">{{ $post->category->name }}</x-ui.badge>
                        @endif
                        <span class="text-ink-muted">{{ ($post->published_at ?? $post->created_at)?->format('Y/m/d') }}</span>
                    </div>
                    <h1 class="text-2xl font-bold leading-snug text-ink sm:text-3xl">{{ $post->title }}</h1>
                    @if($post->excerpt)
                        <p class="mt-4 rounded-control border border-line bg-surface px-4 py-3 text-sm font-medium text-ink-secondary leading-relaxed">{{ $post->excerpt }}</p>
                    @endif
                    <div class="mt-6 whitespace-pre-line text-sm leading-8 text-ink break-words">{{ $post->body }}</div>
                </div>
            </article>
        @else
            <h1 class="mt-5 mb-8 text-3xl font-bold text-ink">{{ $title }}</h1>
            @if($page === 'worksheet')
                <p class="mb-8 text-sm">اسم الطالب ........................................ &nbsp; الصف ....................</p>
                <h2 class="mb-3 text-lg font-semibold text-brand-saudi">كيف نرتّب خطوات الحل؟</h2>
                <p class="leading-8">تريد برمجة روبوت لينقل كتابًا من الطاولة إلى الرف. رتّب التعليمات أدناه بكتابة رقم كل خطوة، ثم جرّبها مع زميلك.</p>
                <ol class="my-5 divide-y divide-line border-y border-line">
                    @foreach(['ضع الكتاب في الرف.', 'تقدّم نحو الطاولة.', 'انتقل إلى الرف.', 'أمسك الكتاب.'] as $step)
                        <li class="py-4">( &nbsp;&nbsp; ) &nbsp; {{ $step }}</li>
                    @endforeach
                </ol>
                @foreach(['ماذا سيحدث إذا بدّلنا الخطوتين الأولى والثانية؟', 'أضف شرطًا لمعالجة حالة عدم وجود كتاب على الطاولة.'] as $task)
                    <p class="mt-6">{{ $task }}</p>
                    <div class="h-14 border-b border-dashed border-line-strong"></div>
                @endforeach
                <x-ui.button class="mt-8 print:hidden" onclick="window.print()"><x-icon name="print"/> طباعة ورقة العمل</x-ui.button>
            @elseif($text !== null)
                <article class="whitespace-pre-line leading-9 break-words text-ink">{{ $text }}</article>
            @else
                <p class="text-ink-secondary">لم يُنشر النص المعتمد بعد. للاستفسار <a class="text-brand-saudi underline" href="{{ $home }}#contact">تواصل معنا</a>.</p>
            @endif
        @endif
    </main>
@else
    <main>
        {{-- ================= FULL-SCREEN EDITORIAL SAUDI HERO (DIRECT OVER PHOTO, NO BOX) ================= --}}
        <section class="relative flex min-h-dvh items-end overflow-hidden border-b border-line bg-[#0B1710] pt-48 pb-8 text-white lg:items-center lg:pt-20 lg:pb-12">
            {{-- Full-Bleed Widescreen Saudi Classroom Photography --}}
            <div class="pointer-events-none absolute inset-0">
                <img
                    src="{{ asset('images/saudi-hero-wide.webp') }}"
                    alt="معلم حاسب سعودي في معمل تقنية رقمية حديث"
                    width="1344"
                    height="756"
                    fetchpriority="high"
                    decoding="async"
                    class="h-full w-full object-cover object-[24%_10%] brightness-[0.94] lg:object-[25%_center]"
                >
                {{-- Desktop: Silky Dark Charcoal-Green Directional Gradient ONLY behind Right Copy (0% over Teacher on Left) --}}
                <div
                    class="hidden lg:block absolute inset-0"
                    style="background: linear-gradient(to left, rgba(8, 22, 14, 0.90) 0%, rgba(8, 22, 14, 0.65) 34%, rgba(8, 22, 14, 0) 58%);"
                ></div>
                {{-- Mobile: Bottom-Up Dark Gradient ONLY behind Bottom Copy (Face & Upper Photo Completely Clear) --}}
                <div
                    class="lg:hidden absolute inset-0"
                    style="background: linear-gradient(to top, rgba(8, 22, 14, 0.96) 0%, rgba(8, 22, 14, 0.80) 42%, rgba(8, 22, 14, 0.15) 66%, rgba(8, 22, 14, 0) 80%);"
                ></div>
            </div>

            {{-- Bottom-Aligned on Mobile / Right-Aligned on Desktop --}}
            <div class="relative z-10 mx-auto w-full max-w-6xl px-5 py-2 lg:py-16">
                <div class="max-w-lg">
                    <h1 class="anim-fade-up text-4xl font-extrabold leading-[1.25] tracking-tight text-white sm:text-5xl lg:text-[3.25rem]">
                        {{ $landing['hero_title'] }}
                    </h1>

                    <p class="anim-fade-up anim-delay-1 mt-4 text-sm leading-8 text-white/85 sm:text-base">
                        {{ $landing['hero_subtitle'] }}
                    </p>

                    <div class="anim-fade-up anim-delay-2 mt-7 flex flex-wrap items-center gap-3">
                        @if($installed)
                            <x-ui.button size="lg" variant="saudi" :href="route('register')" class="transition-transform duration-200 hover:-translate-y-0.5">
                                {{ $landing['hero_cta'] }} <x-icon name="arrow"/>
                            </x-ui.button>
                        @endif
                        <a href="{{ route('login') }}" class="ds-focus inline-flex h-10 items-center justify-center gap-2 rounded-control bg-black/35 px-5 text-sm font-bold text-white transition hover:bg-black/55">
                            تسجيل الدخول
                        </a>
                        @if(! empty($landing['show_reviews']) && $hasReviews && $reviewAverage)
                            <a href="#reviews" class="inline-flex items-center gap-1.5 rounded-control border border-white/20 bg-black/30 px-3 py-2 text-xs font-semibold text-white/90 transition hover:border-white/40">
                                <span class="text-amber-400 [&_svg]:size-3.5 [&_svg]:fill-current"><x-icon name="teacher.favorites"/></span>
                                <span class="tabular-nums font-bold text-white">{{ number_format((float) $reviewAverage, 1) }}</span>
                                <span class="text-white/70">({{ $reviewCount }})</span>
                            </a>
                        @endif
                    </div>

                    {{-- Subtle Dark Translucent Metric Strip --}}
                    @if(! empty($landing['hero_show_stats']))
                        <div class="anim-fade-up anim-delay-3 mt-9 grid grid-cols-3 gap-2.5 border-t border-white/15 pt-6 sm:gap-3">
                            <div class="rounded-card border border-white/15 bg-black/35 px-3.5 py-3">
                                <strong class="block text-xl font-extrabold leading-none text-white tabular-nums">
                                    {{ max((int) ($landingStats['courses'] ?? 0), 1) }}+
                                </strong>
                                <span class="mt-1.5 block text-[11px] font-medium text-white/75 sm:text-xs">مقرر دراسي منظّم</span>
                            </div>
                            <div class="rounded-card border border-white/15 bg-black/35 px-3.5 py-3">
                                <strong class="block text-xl font-extrabold leading-none text-white tabular-nums">
                                    {{ max((int) ($landingStats['files'] ?? 0), 1) }}+
                                </strong>
                                <span class="mt-1.5 block text-[11px] font-medium text-white/75 sm:text-xs">ملف وعرض جاهز</span>
                            </div>
                            <div class="rounded-card border border-white/15 bg-black/35 px-3.5 py-3">
                                <strong class="block text-xl font-extrabold leading-none text-white">100%</strong>
                                <span class="mt-1.5 block text-[11px] font-medium text-white/75 sm:text-xs">توافق مع المنهج</span>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- ================= SUBSCRIPTIONS & PLANS SECTION (الاشتراكات والباقات) ================= --}}
        @if(! empty($landing['show_plans']))
            <section id="plans" class="border-b border-line bg-canvas">
                <div class="mx-auto max-w-6xl px-5 py-14 lg:py-16">
                    <div class="reveal mb-8 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <h2 class="text-2xl font-bold text-ink sm:text-3xl">{{ $landing['plans_title'] }}</h2>
                            @if($landing['plans_subtitle'])
                                <p class="mt-1 text-sm text-ink-secondary">{{ $landing['plans_subtitle'] }}</p>
                            @endif
                        </div>
                        @if($installed)
                            <x-ui.button variant="outline" size="sm" :href="route('login')">لديك حساب؟ سجّل الدخول</x-ui.button>
                        @endif
                    </div>

                    @if(! empty($plans))
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                            @foreach($plans as $plan)
                                <article class="reveal flex flex-col justify-between rounded-card border border-line bg-canvas p-5 transition-all duration-200 hover:-translate-y-0.5 hover:border-line-strong hover:shadow-xs">
                                    <div>
                                        <div class="flex items-start justify-between gap-2">
                                            <h3 class="text-base font-bold text-ink break-words">{{ $plan['name'] }}</h3>
                                            <x-ui.badge variant="mint" class="shrink-0">دفعة واحدة</x-ui.badge>
                                        </div>

                                        @if(! empty($plan['description']))
                                            <p class="mt-1.5 text-xs leading-6 text-ink-secondary break-words">{{ $plan['description'] }}</p>
                                        @endif

                                        {{-- Price Box --}}
                                        <div class="mt-4 rounded-control border border-line bg-surface p-3.5">
                                            <div class="flex items-baseline justify-between gap-2">
                                                <div>
                                                    <strong class="text-2xl font-extrabold text-brand-saudi tabular-nums" dir="ltr">{{ $plan['price'] }}</strong>
                                                    <span class="text-xs font-semibold text-ink-secondary">ر.س</span>
                                                </div>
                                                <span class="text-[11px] font-medium text-ink-muted">{{ $plan['days'] }} يومًا · {{ $plan['device_limit'] }} أجهزة</span>
                                            </div>

                                            @if(! empty($plan['discount']))
                                                <p class="mt-1.5 text-xs font-semibold text-brand-saudi">
                                                    {{ $plan['offer'] }} · خصم {{ number_format($plan['discount'] / 100, 2) }} ر.س
                                                </p>
                                            @endif

                                            @if(! empty($plan['trial_days']))
                                                <p class="mt-1 text-[11px] text-ink-secondary">تشمل تجربة مجانية حتى {{ $plan['trial_days'] }} يومًا</p>
                                            @endif
                                        </div>

                                        {{-- Included Courses --}}
                                        @if(! empty($plan['offerings']))
                                            <div class="mt-4">
                                                <p class="mb-1.5 text-[11px] font-bold text-ink-muted">المقررات المشمولة ({{ count($plan['offerings']) }}):</p>
                                                <ul class="space-y-1.5 text-xs text-ink-secondary">
                                                    @foreach(array_slice($plan['offerings'], 0, 5) as $offering)
                                                        <li class="flex items-start gap-2">
                                                            <span class="mt-0.5 shrink-0 text-brand-saudi [&_svg]:size-3.5"><x-icon name="check"/></span>
                                                            <span class="break-words">{{ $offering['course'] }} <span class="text-ink-muted">· {{ $offering['term'] }}</span></span>
                                                        </li>
                                                    @endforeach
                                                    @if(count($plan['offerings']) > 5)
                                                        <li class="text-[11px] font-semibold text-brand-saudi">+ {{ count($plan['offerings']) - 5 }} مقررات إضافية</li>
                                                    @endif
                                                </ul>
                                            </div>
                                        @endif

                                        {{-- Included Services --}}
                                        @if(! empty($plan['benefits']))
                                            <div class="mt-3.5 border-t border-line pt-3">
                                                <p class="mb-1.5 text-[11px] font-bold text-ink-muted">الخدمات المشمولة:</p>
                                                <div class="flex flex-wrap gap-1.5">
                                                    @foreach(array_slice($plan['benefits'], 0, 5) as $benefitLabel)
                                                        <span class="rounded-control border border-line bg-surface px-2 py-0.5 text-[11px] text-ink-secondary">{{ $benefitLabel }}</span>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="mt-5 border-t border-line pt-4">
                                        <x-ui.button variant="saudi" full :href="$installed ? route('register') : route('login')">
                                            اشترك الآن <x-icon name="arrow"/>
                                        </x-ui.button>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="reveal rounded-card border border-line bg-surface/60 px-6 py-10 text-center">
                            <p class="text-sm font-semibold text-ink">تُجهَّز باقات الاشتراك الموسمية حاليًا.</p>
                            <p class="mt-1 text-xs text-ink-secondary">أنشئ حسابك مجانًا لتصفح العينات المتاحة والحصول على إشعار فور إتاحة الباقات.</p>
                            @if($installed)
                                <div class="mt-4">
                                    <x-ui.button variant="saudi" size="sm" :href="route('register')">{{ $landing['hero_cta'] }} <x-icon name="arrow"/></x-ui.button>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- ================= PLATFORM SERVICES SECTION (الخدمات) ================= --}}
        @if(! empty($landing['show_services']))
            <section id="services" class="border-b border-line bg-surface/60">
                <div class="mx-auto max-w-6xl px-5 py-14 lg:py-16">
                    <div class="reveal mb-8 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <h2 class="text-2xl font-bold text-ink sm:text-3xl">{{ $landing['services_title'] }}</h2>
                            @if($landing['services_subtitle'])
                                <p class="mt-1 text-sm text-ink-secondary">{{ $landing['services_subtitle'] }}</p>
                            @endif
                        </div>
                        @if($installed)
                            <x-ui.button variant="saudi" size="sm" :href="route('register')">استفد من الخدمات الآن <x-icon name="arrow"/></x-ui.button>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach($serviceCatalog ?? [] as $service)
                            <article class="reveal flex flex-col rounded-card border border-line bg-canvas p-5 transition-all duration-200 hover:-translate-y-0.5 hover:border-line-strong hover:shadow-xs">
                                <div class="mb-3.5 flex items-center justify-between gap-2">
                                    <span class="grid size-11 place-items-center rounded-nav border border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi [&_svg]:size-5">
                                        <x-icon :name="$service['icon']"/>
                                    </span>
                                    <x-ui.badge :variant="$service['free'] ? 'mint' : 'saudi'">
                                        {{ $service['free'] ? 'متاحة للمعلمين' : 'ضمن الباقات' }}
                                    </x-ui.badge>
                                </div>
                                <h3 class="text-sm font-bold text-ink">{{ $service['title'] }}</h3>
                                <p class="mt-1.5 text-xs leading-7 text-ink-secondary">{{ $service['description'] }}</p>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- ================= ABOUT US SECTION (من نحن) ================= --}}
        @if(! empty($landing['show_about']))
            <section id="about" class="border-b border-line bg-canvas">
                <div class="mx-auto grid max-w-6xl items-center gap-8 px-5 py-14 lg:grid-cols-12 lg:py-16">
                    <div class="reveal lg:col-span-6">
                        <h2 class="text-2xl font-bold text-ink sm:text-3xl">{{ $landing['about_title'] }}</h2>
                        @if($landing['about_p1'])
                            <p class="mt-3 text-sm leading-8 text-ink-secondary">{{ $landing['about_p1'] }}</p>
                        @endif
                        @if($landing['about_p2'])
                            <p class="mt-3 text-sm leading-8 text-ink-secondary">{{ $landing['about_p2'] }}</p>
                        @endif

                        <div class="mt-6 flex flex-wrap items-center gap-3">
                            @if($installed)
                                <x-ui.button variant="saudi" size="sm" :href="route('register')">انضم إلى المنصة <x-icon name="arrow"/></x-ui.button>
                            @endif
                            @if(! empty($landing['show_contact']))
                                <x-ui.button variant="outline" size="sm" :href="$home.'#contact'">تواصل مع فريقنا</x-ui.button>
                            @endif
                        </div>
                    </div>

                    <div class="reveal grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:col-span-6">
                        @foreach([
                            ['stages', $landing['about_vision_title'], $landing['about_vision_body']],
                            ['courses', $landing['about_mission_title'], $landing['about_mission_body']],
                            ['check', $landing['about_quality_title'], $landing['about_quality_body']],
                            ['teacher.support.index', $landing['about_support_title'], $landing['about_support_body']],
                        ] as [$icon, $pillarTitle, $pillarBody])
                            @if($pillarTitle || $pillarBody)
                                <article class="rounded-card border border-line bg-surface/50 p-4 transition-colors hover:border-line-strong">
                                    <span class="mb-3 grid size-9 place-items-center rounded-control border border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi [&_svg]:size-4">
                                        <x-icon :name="$icon"/>
                                    </span>
                                    <h3 class="text-sm font-bold text-ink">{{ $pillarTitle }}</h3>
                                    <p class="mt-1.5 text-xs leading-6 text-ink-secondary">{{ $pillarBody }}</p>
                                </article>
                            @endif
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- ================= SITE NEWS SECTION (أخبار الموقع) ================= --}}
        @if(! empty($landing['show_news']) && $hasNews)
            <section id="news" class="border-b border-line bg-canvas">
                <div class="mx-auto max-w-6xl px-5 py-14 lg:py-16">
                    <div class="reveal mb-8 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <h2 class="text-2xl font-bold text-ink">{{ $landing['news_title'] }}</h2>
                            @if($landing['news_subtitle'])
                                <p class="mt-1 text-sm text-ink-secondary">{{ $landing['news_subtitle'] }}</p>
                            @endif
                        </div>
                        @if($installed)
                            <x-ui.button variant="outline" size="sm" :href="route('login')">تصفح كل الأخبار <x-icon name="arrow"/></x-ui.button>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                        @foreach($newsPosts as $post)
                            <article class="reveal flex flex-col overflow-hidden rounded-card border border-line bg-canvas transition-all duration-200 hover:-translate-y-0.5 hover:border-line-strong hover:shadow-xs">
                                @if(! empty($post['cover_url']))
                                    <a href="{{ $post['url'] }}" class="block h-44 w-full overflow-hidden border-b border-line bg-surface">
                                        <img src="{{ $post['cover_url'] }}" alt="{{ $post['title'] }}" loading="lazy" decoding="async" class="h-full w-full object-cover transition-transform duration-300 hover:scale-[1.03]">
                                    </a>
                                @else
                                    <a href="{{ $post['url'] }}" class="flex h-28 w-full items-center justify-center border-b border-line bg-brand-saudi-soft/60 text-brand-saudi [&_svg]:size-8">
                                        <x-icon name="news"/>
                                    </a>
                                @endif

                                <div class="flex flex-1 flex-col p-5">
                                    <div class="mb-2.5 flex flex-wrap items-center gap-1.5">
                                        @if(! empty($post['is_pinned']))
                                            <x-ui.badge variant="saudi">مثبّت</x-ui.badge>
                                        @endif
                                        @if(! empty($post['category']))
                                            <x-ui.badge variant="mint">{{ $post['category'] }}</x-ui.badge>
                                        @endif
                                        <span class="ms-auto text-[11px] text-ink-muted tabular-nums">{{ $post['date'] }}</span>
                                    </div>

                                    <h3 class="text-sm font-bold leading-snug text-ink break-words">
                                        <a href="{{ $post['url'] }}" class="ds-focus transition-colors hover:text-brand-saudi">
                                            {{ $post['title'] }}
                                        </a>
                                    </h3>

                                    <p class="mt-2 line-clamp-3 text-xs leading-7 text-ink-secondary break-words">
                                        {{ $post['excerpt'] ?: Str::limit(strip_tags($post['body']), 145) }}
                                    </p>

                                    <div class="mt-auto mt-4 flex justify-end border-t border-line pt-3.5">
                                        <a href="{{ $post['url'] }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-saudi hover:underline">
                                            قراءة التفاصيل <span class="[&_svg]:size-3.5"><x-icon name="arrow"/></span>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- ================= PINNED & APPROVED CUSTOMER REVIEWS (آراء العملاء) ================= --}}
        @if(! empty($landing['show_reviews']))
            <section id="reviews" class="border-b border-line bg-surface/60">
                <div class="mx-auto max-w-6xl px-5 py-14 lg:py-16">
                    <div class="reveal mb-8 flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <h2 class="text-2xl font-bold text-ink sm:text-3xl">{{ $landing['reviews_title'] }}</h2>
                            @if($landing['reviews_subtitle'])
                                <p class="mt-1 text-sm text-ink-secondary">{{ $landing['reviews_subtitle'] }}</p>
                            @endif
                        </div>

                        @if($hasReviews && $reviewAverage)
                            <div class="flex items-center gap-3 rounded-card border border-line bg-canvas px-4 py-2.5">
                                <div class="flex items-center gap-0.5 text-amber-500">
                                    @for($i = 1; $i <= 5; $i++)
                                        <span class="[&_svg]:size-4 [&_svg]:fill-current"><x-icon name="teacher.favorites"/></span>
                                    @endfor
                                </div>
                                <div class="border-s border-line ps-3 leading-tight">
                                    <strong class="block text-sm font-extrabold text-ink tabular-nums">{{ number_format((float) $reviewAverage, 1) }} / 5</strong>
                                    <span class="text-[11px] text-ink-muted">من {{ $reviewCount }} تقييم معتمد</span>
                                </div>
                            </div>
                        @endif
                    </div>

                    @if($hasReviews)
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                            @foreach($testimonials as $review)
                                <article class="reveal flex flex-col justify-between gap-4 rounded-card border border-line bg-canvas p-5 transition-all duration-200 hover:-translate-y-0.5 hover:border-line-strong hover:shadow-xs">
                                    <div>
                                        <div class="mb-3 flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-0.5 text-amber-500" aria-label="تقييم {{ $review['rating'] }} من 5">
                                                @for($i = 1; $i <= 5; $i++)
                                                    <span class="[&_svg]:size-4 {{ $i <= $review['rating'] ? '[&_svg]:fill-current' : 'text-line-strong' }}">
                                                        <x-icon name="teacher.favorites"/>
                                                    </span>
                                                @endfor
                                            </div>
                                            @if(! empty($review['is_featured']))
                                                <x-ui.badge variant="mint">مثبّت</x-ui.badge>
                                            @endif
                                        </div>
                                        <p class="text-sm leading-7 text-ink-secondary break-words">«{{ $review['body'] }}»</p>
                                    </div>

                                    <div class="flex items-center gap-3 border-t border-line pt-3.5">
                                        <span class="grid size-9 shrink-0 place-items-center rounded-control border border-brand-saudi-border bg-brand-saudi-soft text-xs font-bold text-brand-saudi">
                                            {{ mb_substr($review['author_name'], 0, 1) }}
                                        </span>
                                        <div class="min-w-0">
                                            <strong class="block truncate text-sm font-bold text-ink">{{ $review['author_name'] }}</strong>
                                            @if(! empty($review['author_role']))
                                                <span class="block truncate text-xs text-ink-muted">{{ $review['author_role'] }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="reveal rounded-card border border-line bg-canvas px-6 py-10 text-center">
                            <span class="mx-auto mb-3 grid size-11 place-items-center rounded-nav border border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi [&_svg]:size-5">
                                <x-icon name="teacher.favorites"/>
                            </span>
                            <p class="text-sm font-semibold text-ink">ستظهر هنا آراء المعلمين المعتمدة والمثبّتة من لوحة التحكم.</p>
                            <p class="mt-1 text-xs text-ink-secondary">يمكنك إضافة أو اعتماد آراء العملاء من قسم «آراء العملاء» في لوحة الإدارة.</p>
                            @if($installed)
                                <div class="mt-4">
                                    <x-ui.button variant="outline" size="sm" :href="route('login')">سجّل الدخول لمشاركة رأيك</x-ui.button>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- ================= DEDICATED FAQ SECTION (الأسئلة الشائعة) ================= --}}
        @if(! empty($landing['show_faq']))
            <section id="faq" class="border-b border-line bg-canvas">
                <div class="mx-auto max-w-4xl px-5 py-14 lg:py-16">
                    <div class="reveal mb-8 text-center">
                        <h2 class="text-2xl font-bold text-ink sm:text-3xl">{{ $landing['faq_title'] }}</h2>
                        @if($landing['faq_subtitle'])
                            <p class="mt-1.5 text-sm text-ink-secondary">{{ $landing['faq_subtitle'] }}</p>
                        @endif
                    </div>

                    <div class="reveal space-y-3">
                        @foreach(($landing['faq_items'] ?? []) as $faqItem)
                            <details class="group rounded-card border border-line bg-surface/40 px-5 py-4 transition-colors hover:border-line-strong">
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 text-sm font-bold text-ink [&::-webkit-details-marker]:hidden">
                                    <span>{{ $faqItem['q'] ?? '' }}</span>
                                    <svg class="size-4 shrink-0 text-ink-muted transition-transform duration-200 group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="m6 9 6 6 6-6" />
                                    </svg>
                                </summary>
                                <p class="mt-3 border-t border-line pt-3 text-xs leading-7 text-ink-secondary sm:text-sm">{{ $faqItem['a'] ?? '' }}</p>
                            </details>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- ================= DEDICATED CONTACT SECTION (تواصل معنا) ================= --}}
        @if(! empty($landing['show_contact']))
            <section id="contact" class="bg-surface/60">
                <div class="mx-auto max-w-4xl px-5 py-14 lg:py-16">
                    <div class="reveal mb-8 text-center">
                        <h2 class="text-2xl font-bold text-ink sm:text-3xl">{{ $landing['contact_title'] }}</h2>
                        @if($landing['contact_subtitle'])
                            <p class="mt-1.5 text-sm text-ink-secondary">{{ $landing['contact_subtitle'] }}</p>
                        @endif
                    </div>

                    <div class="reveal rounded-card border border-line bg-canvas p-5 sm:p-7">
                        @if($site['email'] || $site['phone'] || $whatsapp)
                            <div class="mb-5 flex flex-wrap items-center gap-3 rounded-control border border-line bg-surface p-3.5 text-xs">
                                @if($site['email'])
                                    <a href="mailto:{{ $site['email'] }}" class="font-semibold text-brand-saudi hover:underline">{{ $site['email'] }}</a>
                                @endif
                                @if($site['phone'])
                                    <a href="tel:{{ $site['phone'] }}" class="font-semibold text-brand-saudi hover:underline"><bdi>{{ $site['phone'] }}</bdi></a>
                                @endif
                                @if($whatsapp)
                                    <x-ui.button variant="mint" size="sm" class="ms-auto" :href="$whatsapp" target="_blank" rel="noopener noreferrer">محادثة واتساب</x-ui.button>
                                @endif
                            </div>
                        @endif

                        @if(session('success'))
                            <p role="status" class="mb-4 rounded-control border border-brand-saudi-border bg-success-soft px-3.5 py-2.5 text-xs font-medium text-brand-saudi">
                                {{ session('success') }}
                            </p>
                        @endif
                        <x-errors/>

                        <form method="post" data-turbo="false" action="{{ route('visitor.contact') }}" class="grid gap-4 sm:grid-cols-2">
                            @csrf
                            <x-ui.input name="name" label="الاسم الكامل" :value="old('name')" maxlength="100" placeholder="مثال: أحمد محمد العتيبي" hint="اسمك الكامل للتواصل والرد." required/>
                            <x-ui.input name="email" type="email" dir="ltr" label="البريد الإلكتروني" :value="old('email')" maxlength="180" placeholder="name@example.com" hint="البريد الذي سيصلك عليه رد فريق الدعم." required/>
                            <label class="text-xs font-medium text-ink-secondary sm:col-span-2">
                                رسالتك
                                <textarea name="body" required maxlength="2000" rows="4" placeholder="اكتب استفسارك أو ملاحظتك بالتفصيل هنا..." class="ds-focus mt-1.5 block w-full rounded-control border border-line bg-surface p-3 text-sm text-ink placeholder:text-ink-muted focus:border-brand-saudi focus:bg-canvas"></textarea>
                            </label>
                            <div class="sm:col-span-2">
                                <x-ui.button type="submit" variant="saudi" full>إرسال الرسالة <x-icon name="arrow"/></x-ui.button>
                            </div>
                        </form>
                    </div>
                </div>
            </section>
        @endif
    </main>

    {{-- Lightweight Scroll-Reveal & Full-Width Navbar Scroll Script --}}
    <script>
        (() => {
            const nav = document.getElementById('landing-navbar');
            const syncNav = () => {
                if (!nav) return;
                const scrolled = window.scrollY > 36;
                nav.classList.toggle('bg-gradient-to-b', !scrolled);
                nav.classList.toggle('from-black/75', !scrolled);
                nav.classList.toggle('via-black/40', !scrolled);
                nav.classList.toggle('to-transparent', !scrolled);
                nav.classList.toggle('bg-[#101613]/95', scrolled);
            };
            syncNav();
            window.addEventListener('scroll', syncNav, { passive: true });

            if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            document.documentElement.classList.add('js-reveal-ready');
            const items = document.querySelectorAll('.reveal');
            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -30px 0px' });
            items.forEach((el) => observer.observe(el));
        })();
    </script>
@endisset

{{-- Executive Saudi Dark Footer --}}
<footer class="relative overflow-hidden bg-[#0B1710] text-white print:hidden">
    <div aria-hidden="true" class="pointer-events-none absolute -top-24 start-0 h-64 w-64 rounded-full bg-brand-saudi/15 blur-3xl"></div>

    <div class="relative mx-auto max-w-6xl px-5 pt-14 pb-8">
        <div class="grid grid-cols-1 gap-10 sm:grid-cols-2 lg:grid-cols-12">
            {{-- Brand & Identity Column --}}
            <div class="lg:col-span-4">
                <a href="{{ $home }}" class="ds-focus inline-flex items-center gap-2.5 rounded-[5px]">
                    <img src="{{ $site['logo'] ? route('site.logo') : asset('images/logo.png') }}" alt="{{ $site['name'] }}" class="h-9 w-auto shrink-0 object-contain">
                    <span class="text-base font-bold tracking-tight text-white">{{ $site['name'] }}</span>
                </a>
                <p class="mt-3.5 max-w-sm text-xs leading-7 text-white/70">
                    {{ $landing['footer_description'] }}
                </p>
                @guest
                    <div class="mt-5 flex flex-wrap items-center gap-2.5">
                        @if(! empty($installed))
                            <x-ui.button variant="saudi" size="sm" :href="route('register')">
                                {{ $landing['hero_cta'] }} <x-icon name="arrow"/>
                            </x-ui.button>
                        @endif
                        <a href="{{ route('login') }}" class="ds-focus inline-flex h-8.5 items-center justify-center rounded-control bg-white/10 px-3.5 text-xs font-bold text-white transition-colors hover:bg-white/20">
                            تسجيل الدخول
                        </a>
                    </div>
                @endguest
            </div>

            {{-- Quick Navigation Links --}}
            <div class="lg:col-span-3">
                <h3 class="text-xs font-bold uppercase tracking-wide text-white">أقسام المنصة</h3>
                <ul class="mt-4 space-y-2.5 text-xs text-white/70">
                    @foreach($navLinks as $anchor => $label)
                        <li>
                            <a href="{{ $home }}#{{ $anchor }}" class="inline-flex items-center gap-1.5 transition-colors hover:text-white">
                                <span class="size-1 rounded-full bg-brand-saudi-accent"></span>
                                <span>{{ $label }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Policies & Legal --}}
            <div class="lg:col-span-2">
                <h3 class="text-xs font-bold uppercase tracking-wide text-white">السياسات</h3>
                <ul class="mt-4 space-y-2.5 text-xs text-white/70">
                    @foreach(App\Services\SiteOptions::POLICIES as $key => $label)
                        <li>
                            <a class="inline-flex items-center gap-1.5 transition-colors hover:text-white" href="{{ route('visitor.policy', $key) }}">
                                <span class="size-1 rounded-full bg-brand-saudi-accent"></span>
                                <span>{{ $label }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Contact & Support --}}
            <div class="lg:col-span-3">
                <h3 class="text-xs font-bold uppercase tracking-wide text-white">التواصل والدعم</h3>
                <div class="mt-4 space-y-3 text-xs text-white/75">
                    @if($site['email'])
                        <a href="mailto:{{ $site['email'] }}" class="flex items-center gap-2 transition-colors hover:text-white">
                            <span class="grid size-7 shrink-0 place-items-center rounded-control bg-white/10 text-brand-saudi-accent [&_svg]:size-3.5"><x-icon name="messages.index"/></span>
                            <span class="truncate" dir="ltr">{{ $site['email'] }}</span>
                        </a>
                    @endif
                    @if($site['phone'])
                        <a href="tel:{{ $site['phone'] }}" class="flex items-center gap-2 transition-colors hover:text-white">
                            <span class="grid size-7 shrink-0 place-items-center rounded-control bg-white/10 text-brand-saudi-accent [&_svg]:size-3.5"><x-icon name="teacher.support.index"/></span>
                            <bdi dir="ltr">{{ $site['phone'] }}</bdi>
                        </a>
                    @endif
                    @if($whatsapp)
                        <div class="pt-1">
                            <a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer" class="ds-focus inline-flex items-center gap-2 rounded-control bg-brand-saudi px-3.5 py-2 text-xs font-bold text-white transition-colors hover:bg-brand-saudi-hover">
                                <span class="[&_svg]:size-3.5"><x-icon name="sms"/></span>
                                <span>محادثة واتساب مباشرة</span>
                            </a>
                        </div>
                    @endif
                    @if(! $site['email'] && ! $site['phone'] && ! $whatsapp)
                        <p class="leading-6 text-white/65">فريق الدعم الفني جاهز لخدمتك عبر نموذج التواصل المباشر أو تذاكر الدعم داخل حسابك.</p>
                        <a href="{{ $home }}#contact" class="inline-flex items-center gap-1.5 font-bold text-brand-saudi-accent hover:underline">
                            أرسل رسالة الآن <span class="[&_svg]:size-3.5"><x-icon name="arrow"/></span>
                        </a>
                    @endif
                </div>
            </div>
        </div>

        {{-- Bottom Copyright Strip --}}
        <div class="mt-10 flex flex-wrap items-center justify-between gap-4 border-t border-white/10 pt-6 text-xs text-white/55">
            <p>© {{ now()->year }} {{ $site['name'] }}. جميع الحقوق محفوظة.</p>
            <div class="flex items-center gap-4">
                <span>{{ $landing['footer_tagline'] }}</span>
                <a href="#top" aria-label="العودة إلى أعلى الصفحة" class="ds-focus inline-flex items-center gap-1 rounded-control bg-white/10 px-2.5 py-1 text-[11px] font-semibold text-white/85 transition-colors hover:bg-white/20 hover:text-white">
                    للأعلى ↑
                </a>
            </div>
        </div>
    </div>
</footer>
</body>
</html>
