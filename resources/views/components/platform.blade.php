@props(['title'])
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php $site = App\Services\SiteOptions::get(); @endphp
    <title>{{ $title }} | {{ $site['name'] }}</title>
    @if(request()->routeIs('tools.*','services.*','templates.*'))
        <meta name="turbo-cache-control" content="no-cache">
    @endif
    <meta name="turbo-prefetch" content="true">
    <meta name="turbo-refresh-method" content="morph">
    <meta name="turbo-refresh-scroll" content="preserve">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-brand :site="$site"/>
</head>
<body class="min-h-dvh bg-surface text-ink">
@auth
    @php
        $user = auth()->user();

        // Sidebar groups ordered strictly from MOST frequent daily usage to LEAST frequent per role
        $navGroups = [];

        if ($user->can('teacher')) {
            $routeCourseParam = request()->route('course');
            $activeCourseId = request()->routeIs('teacher.course', 'teacher.course.category', 'teacher.preview')
                ? (int) ($routeCourseParam instanceof \App\Models\Course ? $routeCourseParam->id : $routeCourseParam)
                : null;
            $activeTermId = request()->integer('term') ?: null;

            $navGroups = [
                [
                    'title' => null,
                    'icon' => 'admin',
                    'items' => [
                        ['key' => 'teacher', 'label' => 'لوحة المعلم', 'icon' => 'admin', 'active' => request()->routeIs('teacher')],
                    ],
                ],
            ];

            // Terms & Courses Accordion Groups (نظام الفصول الدراسية)
            if (! empty($sidebarTerms)) {
                foreach ($sidebarTerms as $termIndex => $sidebarTerm) {
                    $termId = (int) $sidebarTerm['id'];
                    $termItems = [];
                    foreach ($sidebarTerm['courses'] as $termCourse) {
                        $courseId = (int) $termCourse['id'];
                        $isTermCourseActive = $activeCourseId === $courseId
                            && ($activeTermId ? $activeTermId === $termId : $termIndex === 0);
                        $termItems[] = [
                            'href' => route('teacher.course', ['course' => $courseId, 'term' => $termId]),
                            'label' => $termCourse['name'],
                            'icon' => 'courses',
                            'active' => $isTermCourseActive,
                        ];
                    }
                    $navGroups[] = [
                        'title' => $sidebarTerm['name'].' - '.$sidebarTerm['year'],
                        'icon' => 'terms',
                        'open_default' => $termIndex === 0 && request()->routeIs('teacher'),
                        'items' => $termItems,
                    ];
                }
            }

            $navGroups[] = [
                'title' => 'المحتوى والمكتبات',
                'icon' => 'library',
                'items' => [
                    ['key' => 'teacher.courses',     'label' => 'كل المقررات',     'icon' => 'courses',           'active' => request()->routeIs('teacher.courses*')],
                    ['key' => 'tools.home',          'label' => 'خدمات المعلم',    'icon' => 'toolbox',           'active' => request()->routeIs('tools.*') && ! request()->routeIs('tools.license.*')],
                    ['key' => 'tools.license.index', 'label' => 'الرخصة المهنية',  'icon' => 'license.index',     'active' => request()->routeIs('tools.license.*')],
                    ['key' => 'teacher.search',      'label' => 'البحث الشامل',    'icon' => 'teacher.search',    'active' => request()->routeIs('teacher.search')],
                    ['key' => 'teacher.favorites',   'label' => 'المفضلة',         'icon' => 'teacher.favorites', 'active' => request()->routeIs('teacher.favorites')],
                    ['key' => 'teacher.downloads',   'label' => 'التحميلات',       'icon' => 'download',          'active' => request()->routeIs('teacher.downloads')],
                    ['key' => 'teacher.history',     'label' => 'آخر مشاهدة',      'icon' => 'teacher.history',   'active' => request()->routeIs('teacher.history')],
                ],
            ];
            $navGroups[] = [
                'title' => 'الاشتراكات والتواصل',
                'icon' => 'billing.index',
                'items' => [
                    ['key' => 'teacher.news.index',    'label' => 'أخبار الموقع',         'icon' => 'news',                  'active' => request()->routeIs('teacher.news.*')],
                    ['key' => 'teacher.reviews.index', 'label' => 'آراء العملاء',         'icon' => 'teacher.favorites',     'active' => request()->routeIs('teacher.reviews.*')],
                    ['key' => 'teacher.notifications', 'label' => 'الرسائل والإشعارات',   'icon' => 'teacher.notifications', 'active' => request()->routeIs('teacher.notifications')],
                    ['key' => 'teacher.billing',       'label' => 'الاشتراكات والمالية',  'icon' => 'billing.index',         'active' => request()->routeIs('teacher.billing', 'billing.show')],
                    ['key' => 'teacher.plans',         'label' => 'الباقات',              'icon' => 'plans.index',           'active' => request()->routeIs('teacher.plans')],
                    ['key' => 'teacher.support.index', 'label' => 'الدعم الفني',          'icon' => 'teacher.support.index', 'active' => request()->routeIs('teacher.support.*')],
                ],
            ];
        } else {
            // Exact terminology & structure requested by the client in the video
            $adminCandidates = [
                [
                    'title' => null,
                    'icon' => 'admin',
                    'items' => [
                        ['key' => 'admin', 'label' => 'لوحة التحكم', 'ability' => 'admin', 'active' => request()->routeIs('admin')],
                    ],
                ],
                [
                    'title' => 'المحتوى والمكتبات',
                    'icon' => 'library',
                    'items' => [
                        ['key' => 'library',        'label' => 'التحميلات',                          'icon' => 'upload',  'ability' => 'manage-content',  'active' => request()->routeIs('library*')],
                        ['key' => 'academics',      'label' => 'هيكلة الدراسة والمراحل التعليمية',   'ability' => 'manage-content',  'active' => request()->routeIs('academics.*')],
                        ['key' => 'license.index',  'label' => 'الرخصة المهنية',                     'ability' => 'manage-content',  'active' => request()->routeIs('license.*')],
                        ['key' => 'services.index', 'label' => 'إدارة خدمات المعلم',                 'icon' => 'toolbox', 'ability' => 'manage-services', 'active' => request()->routeIs('services.*', 'templates.*')],
                    ],
                ],
                [
                    'title' => 'أخبار الموقع',
                    'icon' => 'news',
                    'items' => [
                        ['key' => 'news.index',      'label' => 'كل الأخبار',      'icon' => 'lessons',    'ability' => 'manage-content', 'active' => request()->routeIs('news.index', 'news.edit')],
                        ['key' => 'news.create',     'label' => 'إضافة خبر',       'icon' => 'add',        'ability' => 'manage-content', 'active' => request()->routeIs('news.create')],
                        ['key' => 'news.categories', 'label' => 'تصنيفات الأخبار', 'icon' => 'categories', 'ability' => 'manage-content', 'active' => request()->routeIs('news.categories*')],
                    ],
                ],
                [
                    'title' => 'الاشتراكات والمالية',
                    'icon' => 'billing.index',
                    'items' => [
                        ['key' => 'billing.index',   'label' => 'الاشتراكات والمالية', 'ability' => 'view-finance',   'active' => request()->routeIs('billing.*')],
                        ['key' => 'plans.index',     'label' => 'الباقات',             'ability' => 'view-finance',   'active' => request()->routeIs('plans.*')],
                        ['key' => 'reports.index',   'label' => 'التقارير المالية',    'ability' => 'view-finance',   'active' => request()->routeIs('reports.index')],
                        ['key' => 'marketing.index', 'label' => 'العروض والكوبونات',   'ability' => 'manage-billing', 'active' => request()->routeIs('marketing.*', 'invoice-mail.*')],
                        ['key' => 'refunds.index',   'label' => 'طلبات الاسترداد',     'ability' => 'view-finance',   'active' => request()->routeIs('refunds.*')],
                    ],
                ],
                [
                    'title' => 'المستخدمون والرسائل',
                    'icon' => 'users.index',
                    'items' => [
                        ['key' => 'users.index',         'label' => 'المستخدمون',         'ability' => 'view-users',     'active' => request()->routeIs('users.*')],
                        ['key' => 'announcements.index', 'label' => 'الرسائل والإشعارات', 'icon' => 'teacher.notifications', 'ability' => 'announce', 'active' => request()->routeIs('announcements.*')],
                        ['key' => 'reviews.index',       'label' => 'آراء العملاء',       'icon' => 'teacher.favorites',     'ability' => 'manage-content', 'active' => request()->routeIs('reviews.*')],
                        ['key' => 'admin.support.index', 'label' => 'الدعم الفني',        'ability' => 'support',        'active' => request()->routeIs('admin.support.*')],
                        ['key' => 'inbox.index',         'label' => 'رسائل التواصل',      'icon' => 'messages.index',        'ability' => 'support', 'active' => request()->routeIs('inbox.*')],
                    ],
                ],
                [
                    'title' => 'النظام والإعدادات',
                    'icon' => 'gateways.index',
                    'items' => [
                        ['key' => 'site.settings',  'label' => 'الإعدادات العامة',    'icon' => 'security.index', 'ability' => 'manage-settings', 'active' => request()->routeIs('site.*')],
                        ['key' => 'gateways.index', 'label' => 'بوابات الدفع',        'ability' => 'manage-gateways', 'active' => request()->routeIs('gateways.index')],
                        ['key' => 'messages.index', 'label' => 'البريد والرسائل',     'ability' => 'manage-messages', 'active' => request()->routeIs('messages.index')],
                        ['key' => 'roles',          'label' => 'الصلاحيات',           'ability' => 'admin',           'active' => request()->routeIs('roles')],
                        ['key' => 'backups.index',  'label' => 'النسخ الاحتياطي',     'icon' => 'download', 'ability' => 'owner', 'active' => request()->routeIs('backups.*')],
                    ],
                ],
            ];

            foreach ($adminCandidates as $group) {
                $visible = array_values(array_filter($group['items'], fn ($item) => $user->can($item['ability'])));
                if ($visible !== []) {
                    $navGroups[] = [
                        'title' => $group['title'],
                        'icon' => $group['icon'],
                        'items' => array_map(fn ($item) => [...$item, 'icon' => $item['icon'] ?? $item['key']], $visible),
                    ];
                }
            }
        }

        // Personal account & devices (all roles)
        $navGroups[] = [
            'title' => 'الحساب',
            'icon' => 'account',
            'items' => [
                ['key' => 'account',        'label' => 'حسابي',               'icon' => 'account',        'active' => request()->routeIs('account')],
                ['key' => 'security.index', 'label' => 'الأجهزة وسجل الدخول', 'icon' => 'security.index', 'active' => request()->routeIs('security.index')],
            ],
        ];
    @endphp

    <div class="lg:flex min-h-dvh w-full">
        {{-- Compact Zoomed-Out Collapsible Saudi Sidebar --}}
        <aside
            id="platform-sidebar"
            data-expanded="true"
            class="group/sidebar print:hidden bg-canvas border-b lg:border-b-0 lg:border-e border-line lg:w-14 lg:data-[expanded=true]:w-56 lg:sticky lg:top-0 lg:h-dvh flex flex-col shrink-0 transition-[width] duration-200 ease-out"
        >
            {{-- Sidebar Top Brand Header --}}
            <div class="flex h-12 shrink-0 items-center justify-between border-b border-line px-3 lg:group-data-[expanded=false]/sidebar:justify-center lg:group-data-[expanded=false]/sidebar:px-1.5">
                <a href="{{ route('home') }}" class="ds-focus flex items-center gap-2 rounded-[5px] min-w-0">
                    <img src="{{ $site['logo']?route('site.logo'):asset('images/logo.png') }}" alt="{{ $site['name'] }}" class="h-7 w-auto shrink-0 object-contain">
                    <span class="truncate text-sm font-bold tracking-tight lg:group-data-[expanded=false]/sidebar:hidden">
                        {{ $site['name'] }}
                    </span>
                </a>

                {{-- Desktop Collapse Button --}}
                <button
                    type="button"
                    data-sidebar-toggle
                    aria-expanded="true"
                    title="طي / توسيع القائمة"
                    class="ds-focus hidden lg:inline-flex lg:group-data-[expanded=false]/sidebar:hidden h-6 w-6 shrink-0 items-center justify-center rounded-[5px] border border-line bg-surface text-ink-secondary transition hover:border-line-strong hover:text-brand-saudi cursor-pointer"
                >
                    <svg class="h-3 w-3 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m15 18-6-6 6-6" />
                    </svg>
                </button>

                {{-- Mobile Quick Logout --}}
                <form method="post" action="{{ route('logout') }}" data-turbo="false" class="lg:hidden">
                    @csrf
                    <button class="cursor-pointer text-[11px] font-medium text-danger border border-red-200 bg-danger-soft rounded-[5px] px-2 py-1">خروج</button>
                </form>
            </div>

            {{-- Collapsed Expand Button (Desktop only) --}}
            <div class="hidden lg:group-data-[expanded=false]/sidebar:flex justify-center border-b border-line py-1.5">
                <button
                    type="button"
                    data-sidebar-toggle
                    aria-expanded="false"
                    title="توسيع القائمة"
                    class="ds-focus inline-flex h-6 w-6 items-center justify-center rounded-[5px] border border-line bg-surface text-ink-secondary transition hover:border-line-strong hover:text-brand-saudi cursor-pointer"
                >
                    <svg class="h-3 w-3 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m9 18 6-6-6-6" />
                    </svg>
                </button>
            </div>

            {{-- Collapsible Accordion Navigation --}}
            <nav class="flex gap-1 px-2 py-2 overflow-x-auto no-scrollbar lg:flex-1 lg:overflow-y-auto lg:overflow-x-hidden lg:flex-col lg:gap-1">
                @foreach($navGroups as $groupIndex => $group)
                    @php
                        $hasActive = collect($group['items'])->contains(fn ($item) => $item['active']);
                        $isOpen = $hasActive || ! empty($group['open_default']);
                        $isCollapsible = ! empty($group['title']);
                    @endphp

                    @if(! $isCollapsible)
                        {{-- Top-Level Direct Entry Link (Dashboard) --}}
                        @foreach($group['items'] as $item)
                            <a
                                href="{{ $item['href'] ?? route($item['key']) }}"
                                title="{{ $item['label'] }}"
                                @class([
                                    'ds-focus flex items-center whitespace-nowrap gap-2.5 rounded-nav border px-2.5 py-2 text-[13px] font-bold transition lg:group-data-[expanded=false]/sidebar:justify-center lg:group-data-[expanded=false]/sidebar:px-0',
                                    'bg-brand-saudi text-white border-brand-saudi' => $item['active'],
                                    'border-transparent text-ink hover:bg-surface hover:border-line' => ! $item['active'],
                                ])
                            >
                                <span class="shrink-0 [&_svg]:size-4"><x-icon :name="$item['icon']"/></span>
                                <span class="truncate lg:group-data-[expanded=false]/sidebar:hidden">{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    @else
                        {{-- Collapsible Section Accordion (Desktop Expanded) / Flat Strip (Mobile & Icon-Only Mode) --}}
                        <div
                            data-nav-group="{{ $groupIndex }}"
                            data-open="{{ $isOpen ? 'true' : 'false' }}"
                            class="group/navgrp flex gap-1 lg:flex-col lg:gap-0.5 lg:border-t lg:border-line/70 lg:pt-1"
                        >
                            <button
                                type="button"
                                data-nav-group-toggle
                                aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
                                @class([
                                    'ds-focus hidden lg:flex lg:group-data-[expanded=false]/sidebar:hidden w-full items-center justify-between gap-2 rounded-nav border px-2.5 py-2 text-[13px] font-bold transition cursor-pointer',
                                    'border-brand-saudi-border/70 bg-brand-saudi-soft/60 text-brand-saudi' => $hasActive,
                                    'border-transparent text-ink hover:bg-surface hover:border-line' => ! $hasActive,
                                ])
                            >
                                <span class="flex items-center gap-2 min-w-0">
                                    <span @class(['shrink-0 [&_svg]:size-4', 'text-brand-saudi' => $hasActive, 'text-ink-secondary' => ! $hasActive])>
                                        <x-icon :name="$group['icon']"/>
                                    </span>
                                    <span class="truncate">{{ $group['title'] }}</span>
                                </span>
                                <svg class="size-3.5 shrink-0 text-ink-muted transition-transform duration-200 group-data-[open=true]/navgrp:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m6 9 6 6 6-6" />
                                </svg>
                            </button>

                            <div class="flex gap-1 lg:hidden lg:group-data-[open=true]/navgrp:flex lg:group-data-[expanded=false]/sidebar:flex lg:flex-col lg:gap-0.5 lg:ms-2.5 lg:ps-2 lg:border-s lg:border-line lg:mt-0.5 lg:mb-1 lg:group-data-[expanded=false]/sidebar:ms-0 lg:group-data-[expanded=false]/sidebar:ps-0 lg:group-data-[expanded=false]/sidebar:border-s-0">
                                @foreach($group['items'] as $item)
                                    <a
                                        href="{{ $item['href'] ?? route($item['key']) }}"
                                        title="{{ $item['label'] }}"
                                        @class([
                                            'ds-focus flex items-center whitespace-nowrap gap-2 rounded-nav border px-2.5 py-1.5 text-xs font-medium transition lg:group-data-[expanded=false]/sidebar:justify-center lg:group-data-[expanded=false]/sidebar:px-0',
                                            'bg-brand-saudi text-white border-brand-saudi' => $item['active'],
                                            'border-transparent text-ink-secondary hover:bg-surface hover:border-line hover:text-ink' => ! $item['active'],
                                        ])
                                    >
                                        <span class="shrink-0 [&_svg]:size-4"><x-icon :name="$item['icon']"/></span>
                                        <span class="truncate lg:group-data-[expanded=false]/sidebar:hidden">{{ $item['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </nav>

            {{-- Compact Bottom Sign Out Footer --}}
            <div class="mt-auto hidden lg:block shrink-0 border-t border-line p-2">
                <form method="post" action="{{ route('logout') }}" data-turbo="false">
                    @csrf
                    <button
                        title="تسجيل الخروج"
                        class="ds-focus flex w-full items-center gap-2 rounded-nav border border-transparent px-2.5 py-1.5 text-xs font-medium text-danger transition hover:border-red-200 hover:bg-danger-soft cursor-pointer lg:group-data-[expanded=false]/sidebar:justify-center lg:group-data-[expanded=false]/sidebar:px-0"
                    >
                        <span class="shrink-0 [&_svg]:size-4"><x-icon name="logout"/></span>
                        <span class="truncate lg:group-data-[expanded=false]/sidebar:hidden">تسجيل الخروج</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Content Column --}}
        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Sticky Top Navbar (height matched cleanly to h-12 sidebar header) --}}
            @if($user->can('teacher'))
                <x-site-notice :site="$site"/>
            @endif
            <header class="print:hidden sticky top-0 z-20 flex h-12 shrink-0 items-center justify-between gap-3 border-b border-line bg-canvas/95 px-4 backdrop-blur-md sm:px-5">
                <h1 class="text-base font-semibold tracking-tight text-ink truncate">{{ $title }}</h1>

                <div class="flex shrink-0 items-center gap-2">
                @isset($unreadNotices)
                    <a class="ds-focus relative grid size-8 place-items-center rounded-control border border-line text-brand-saudi hover:bg-brand-saudi-soft [&_svg]:size-4" href="{{ $user->can('teacher') ? route('teacher.notifications') : route('admin.support.index',['unread'=>1]) }}" aria-label="{{ $user->can('teacher')?'الإشعارات غير المقروءة':'تذاكر الدعم غير المقروءة' }} {{ $unreadNotices }}">
                        <x-icon name="teacher.notifications"/>
                        @if($unreadNotices)
                            <span class="absolute -top-1.5 -end-1.5 rounded-[5px] bg-brand-saudi px-1 min-w-4 text-center text-[10px] leading-4 text-white">{{ $unreadNotices>99?'99+':$unreadNotices }}</span>
                        @endif
                    </a>
                @endisset
                <a class="ds-focus flex items-center gap-2 rounded-[5px] px-1.5 py-0.5 transition hover:bg-surface" href="{{ route('account') }}">
                    <div class="grid place-items-center rounded-[5px] border border-brand-saudi-border w-8 h-8 bg-brand-saudi-soft text-brand-saudi font-bold text-xs">
                        {{ mb_substr($user->name, 0, 1) }}
                    </div>
                    <div class="hidden sm:block leading-tight">
                        <b class="block max-w-40 truncate text-xs font-semibold text-ink">{{ $user->name }}</b>
                        <span class="text-[10px] text-ink-muted">{{ $user->role->label() }}</span>
                    </div>
                </a>
                </div>
            </header>

            {{-- Compact Main Content Area --}}
            <main class="min-w-0 flex-1 w-full mx-auto max-w-7xl p-4 sm:p-5">
                @if($site['maintenance'] && $user->can('admin'))<p class="mb-3 rounded-control bg-warning-soft p-3 text-sm text-warning">وضع الصيانة مفعّل. الموقع مغلق للزوار والمعلمين.</p>@endif
                @if(session('success'))
                    <p role="status" class="mb-4 rounded-control border border-brand-saudi-border bg-success-soft px-4 py-3 text-sm font-medium text-brand-saudi">
                        {{ session('success') }}
                    </p>
                @endif
                <x-errors/>
                {{ $slot }}
            </main>
        </div>
    </div>
@else
    {{ $slot }}
@endauth
</body>
</html>
