@props(['title'])
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | معلم الحاسب</title>
    @if(request()->routeIs('tools.*','services.*'))
        <meta name="turbo-cache-control" content="no-cache">
    @endif
    <meta name="turbo-prefetch" content="true">
    <meta name="turbo-refresh-method" content="morph">
    <meta name="turbo-refresh-scroll" content="preserve">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-surface text-ink">
@auth
    @php
        $user = auth()->user();

        // Sidebar groups ordered strictly from MOST frequent daily usage to LEAST frequent per role
        $navGroups = [];

        if ($user->can('teacher')) {
            $navGroups = [
                // 1. Entry point
                [
                    ['key' => 'teacher', 'label' => 'الرئيسية', 'icon' => 'admin', 'active' => request()->routeIs('teacher')],
                ],
                // 2. Core daily teaching workflow
                [
                    ['key'=>'tools.home','label'=>'خدمات المعلم','icon'=>'toolbox','active'=>request()->routeIs('tools.*')],
                    ['key' => 'teacher.courses',       'label' => 'المقررات',       'icon' => 'courses',               'active' => request()->routeIs('teacher.course*', 'teacher.preview')],
                    ['key' => 'teacher.search',        'label' => 'البحث الشامل',   'icon' => 'teacher.search',        'active' => request()->routeIs('teacher.search')],
                    ['key' => 'teacher.favorites',     'label' => 'المفضلة',        'icon' => 'teacher.favorites',     'active' => request()->routeIs('teacher.favorites')],
                    ['key' => 'teacher.history',       'label' => 'آخر مشاهدة',     'icon' => 'teacher.history',       'active' => request()->routeIs('teacher.history')],
                    ['key' => 'teacher.downloads',     'label' => 'سجل التحميلات',  'icon' => 'download',              'active' => request()->routeIs('teacher.downloads')],
                    ['key' => 'teacher.notifications', 'label' => 'الإشعارات',      'icon' => 'teacher.notifications', 'active' => request()->routeIs('teacher.notifications')],
                ],
                // 3. Occasional support & subscription
                [
                    ['key' => 'teacher.support.index', 'label' => 'الدعم الفني',          'icon' => 'teacher.support.index', 'active' => request()->routeIs('teacher.support.*')],
                    ['key' => 'teacher.billing',       'label' => 'اشتراكاتي وفواتيري',   'icon' => 'billing.index',         'active' => request()->routeIs('teacher.billing', 'billing.show')],
                    ['key' => 'teacher.plans',         'label' => 'الباقات',              'icon' => 'plans.index',           'active' => request()->routeIs('teacher.plans')],
                ],
            ];
        } else {
            // Admin & Owner groups ordered from daily operations -> periodic management -> rare system config
            $adminCandidates = [
                // 1. Entry point
                [
                    ['key' => 'admin', 'label' => 'نظرة عامة', 'ability' => 'admin', 'active' => request()->routeIs('admin')],
                ],
                // 2. High-frequency daily operations
                [
                    ['key'=>'services.index','label'=>'إدارة خدمات المعلم','icon'=>'toolbox','ability'=>'admin','active'=>request()->routeIs('services.*')],
                    ['key'=>'license.index','label'=>'دورة الرخصة المهنية','ability'=>'manage-content','active'=>request()->routeIs('license.*')],
                    ['key' => 'library',             'label' => 'مكتبة المحتوى',                                           'ability' => 'manage-content', 'active' => request()->routeIs('library*')],
                    ['key' => 'academics',           'label' => 'الهيكل الدراسي',                                          'ability' => 'manage-content', 'active' => request()->routeIs('academics.*')],
                    ['key' => 'admin.support.index', 'label' => 'الدعم الفني',                                             'ability' => 'admin',          'active' => request()->routeIs('admin.support.*')],
                    ['key' => 'billing.index',       'label' => 'الاشتراكات والفواتير',                                    'ability' => 'view-finance',   'active' => request()->routeIs('billing.*')],
                    ['key' => 'users.index',         'label' => $user->can('manage-users') ? 'المستخدمون' : 'المعلمون',    'ability' => 'view-users',     'active' => request()->routeIs('users.*')],
                    ['key' => 'reports.index',       'label' => 'التقارير والإحصائيات',                                    'ability' => 'view-finance',   'active' => request()->routeIs('reports.index')],
                ],
                [
                    ['key'=>'marketing.index','label'=>'الاشتراكات والتسويق','ability'=>'manage-billing','active'=>request()->routeIs('marketing.*','invoice-mail.*')],
                    ['key'=>'refunds.index','label'=>'طلبات الاسترداد','ability'=>'view-finance','active'=>request()->routeIs('refunds.*')],
                ],
                // 3. Periodic pricing & communication
                [
                    ['key' => 'plans.index',    'label' => 'الباقات والأسعار', 'ability' => 'view-finance',    'active' => request()->routeIs('plans.*')],
                    ['key' => 'messages.index', 'label' => 'البريد والرسائل',  'ability' => 'manage-messages', 'active' => request()->routeIs('messages.index')],
                ],
                // 4. Rare system configuration & audit
                [
                    ['key' => 'gateways.index', 'label' => 'بوابات الدفع',       'ability' => 'manage-gateways', 'active' => request()->routeIs('gateways.index')],
                    ['key' => 'roles',          'label' => 'الأدوار والصلاحيات', 'ability' => 'admin',           'active' => request()->routeIs('roles')],
                    ['key' => 'activity',       'label' => 'سجل التغييرات',      'ability' => 'audit',           'active' => request()->routeIs('activity')],
                ],
            ];

            foreach ($adminCandidates as $group) {
                $visible = array_values(array_filter($group, fn ($item) => $user->can($item['ability'])));
                if ($visible !== []) {
                    $navGroups[] = array_map(fn ($item) => [...$item, 'icon' => $item['icon'] ?? $item['key']], $visible);
                }
            }
        }

        // Lowest-frequency personal account & security settings (all roles)
        $navGroups[] = [
            ['key' => 'account',        'label' => 'حسابي',               'icon' => 'account',        'active' => request()->routeIs('account')],
            ['key' => 'security.index', 'label' => 'الأجهزة وسجل الدخول', 'icon' => 'security.index', 'active' => request()->routeIs('security.index')],
        ];
    @endphp

    <div class="lg:flex min-h-dvh w-full">
        {{-- Compact Zoomed-Out Collapsible Saudi Sidebar --}}
        <aside
            id="platform-sidebar"
            data-expanded="true"
            class="group/sidebar print:hidden bg-canvas border-b lg:border-b-0 lg:border-e border-line lg:w-14 lg:data-[expanded=true]:w-52 lg:sticky lg:top-0 lg:h-dvh flex flex-col shrink-0 transition-[width] duration-200 ease-out"
        >
            {{-- Sidebar Top Brand Header --}}
            <div class="flex h-12 shrink-0 items-center justify-between border-b border-line px-3 lg:group-data-[expanded=false]/sidebar:justify-center lg:group-data-[expanded=false]/sidebar:px-1.5">
                <a href="{{ route('home') }}" class="ds-focus flex items-center gap-2 rounded-[5px] min-w-0">
                    <img src="{{ asset('images/logo.png') }}" alt="معلم الحاسب" class="h-7 w-auto shrink-0 object-contain">
                    <span class="truncate text-sm font-bold tracking-tight lg:group-data-[expanded=false]/sidebar:hidden">
                        <span class="text-brand-saudi">معلم</span> <span class="text-ink">الحاسب</span>
                    </span>
                </a>

                {{-- Desktop Collapse Button --}}
                <button
                    type="button"
                    data-sidebar-toggle
                    aria-expanded="true"
                    title="طي / توسيع القائمة"
                    class="ds-focus hidden lg:inline-flex lg:group-data-[expanded=false]/sidebar:hidden h-6 w-6 shrink-0 items-center justify-center rounded-[5px] border border-line bg-surface text-ink-secondary transition hover:border-brand-saudi hover:text-brand-saudi cursor-pointer"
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
                    class="ds-focus inline-flex h-6 w-6 items-center justify-center rounded-[5px] border border-line bg-surface text-ink-secondary transition hover:border-brand-saudi hover:text-brand-saudi cursor-pointer"
                >
                    <svg class="h-3 w-3 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m9 18 6-6-6-6" />
                    </svg>
                </button>
            </div>

            {{-- Compact Navigation Links --}}
            <nav class="flex gap-1 px-2 py-2 overflow-x-auto no-scrollbar lg:flex-1 lg:overflow-y-auto lg:overflow-x-hidden lg:flex-col lg:gap-0.5">
                @foreach($navGroups as $groupIndex => $group)
                    @if($groupIndex > 0)
                        <div class="hidden lg:block my-1 h-px w-full bg-line"></div>
                    @endif

                    @foreach($group as $item)
                        <a
                            href="{{ route($item['key']) }}"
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
