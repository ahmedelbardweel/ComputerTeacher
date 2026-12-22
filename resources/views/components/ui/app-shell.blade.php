@props([
    'title' => 'نظام التصميم',
    'activeNav' => 'overview',
    'dir' => 'rtl',
])

@php
    $topNav = [
        ['key' => 'overview', 'label' => 'نظرة عامة', 'href' => '#overview', 'icon' => 'grid'],
    ];

    $mainNav = [
        ['key' => 'library',       'label' => 'مكتبة المحتوى',       'href' => '#cards',      'icon' => 'library'],
        ['key' => 'plans',         'label' => 'الباقات والأسعار',    'href' => '#tokens',     'icon' => 'layers'],
        ['key' => 'subscriptions', 'label' => 'الاشتراكات والفواتير', 'href' => '#components', 'icon' => 'card'],
        ['key' => 'users',         'label' => 'المستخدمون',          'href' => '#cards',      'icon' => 'users'],
        ['key' => 'roles',         'label' => 'الأدوار والصلاحيات',  'href' => '#typography', 'icon' => 'shield'],
        ['key' => 'changelog',     'label' => 'سجل التغييرات',       'href' => '#tokens',     'icon' => 'history'],
        ['key' => 'account',       'label' => 'حسابي',               'href' => '#components', 'icon' => 'user'],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ $dir === 'rtl' ? 'ar' : 'en' }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — معلم الحاسب</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-dvh overflow-hidden bg-surface text-ink">

    <div class="flex h-dvh w-full overflow-hidden bg-surface">
        {{-- Saudi "معلم الحاسب" Sidebar (Expanded by default, collapsible) --}}
        <aside
            id="app-sidebar"
            data-expanded="true"
            class="group/sidebar hidden md:flex h-full w-16 data-[expanded=true]:w-60 shrink-0 flex-col justify-between border-e border-line bg-canvas transition-[width] duration-200 ease-out overflow-hidden"
        >
            {{-- Sidebar Top Brand Header --}}
            <div class="flex h-13 shrink-0 items-center justify-center border-b border-line px-2.5 group-data-[expanded=true]/sidebar:justify-between group-data-[expanded=true]/sidebar:px-3.5">
                <a href="{{ url('/') }}" class="ds-focus flex items-center gap-2.5 rounded-[5px] min-w-0">
                    <img src="{{ asset('images/logo.png') }}" alt="معلم الحاسب" class="h-7 w-auto shrink-0 object-contain">
                    <span class="hidden truncate text-base font-bold tracking-tight text-ink group-data-[expanded=true]/sidebar:inline">
                        <span class="text-brand-saudi">معلم</span> الحاسب
                    </span>
                </a>

                <button
                    type="button"
                    data-sidebar-toggle
                    aria-expanded="true"
                    aria-controls="app-sidebar"
                    title="طي / توسيع القائمة"
                    class="ds-focus hidden h-7 w-7 shrink-0 items-center justify-center rounded-[5px] border border-line bg-surface text-ink-secondary transition hover:border-brand-saudi hover:text-brand-saudi cursor-pointer group-data-[expanded=true]/sidebar:inline-flex"
                >
                    <svg class="h-3.5 w-3.5 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m15 18-6-6 6-6" />
                    </svg>
                </button>
            </div>

            {{-- Collapsed Expand Button (shown only when collapsed) --}}
            <div class="flex justify-center border-b border-line py-2 group-data-[expanded=true]/sidebar:hidden">
                <button
                    type="button"
                    data-sidebar-toggle
                    aria-expanded="false"
                    aria-controls="app-sidebar"
                    title="توسيع القائمة"
                    class="ds-focus inline-flex h-7 w-7 items-center justify-center rounded-[5px] border border-line bg-surface text-ink-secondary transition hover:border-brand-saudi hover:text-brand-saudi cursor-pointer"
                >
                    <svg class="h-3.5 w-3.5 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m9 18 6-6-6-6" />
                    </svg>
                </button>
            </div>

            {{-- Navigation Groups --}}
            <nav aria-label="التنقّل الرئيسي" class="flex-1 overflow-y-auto overflow-x-hidden no-scrollbar px-2.5 py-3">
                {{-- Top Overview Group --}}
                <div class="space-y-1">
                    @foreach ($topNav as $item)
                        @php $isActive = $activeNav === $item['key']; @endphp
                        <a
                            href="{{ $item['href'] }}"
                            data-nav-item
                            data-active="{{ $isActive ? 'true' : 'false' }}"
                            title="{{ $item['label'] }}"
                            aria-label="{{ $item['label'] }}"
                            @class([
                                'ds-focus flex h-9 items-center rounded-nav border transition-all duration-150 justify-center group-data-[expanded=true]/sidebar:justify-start group-data-[expanded=true]/sidebar:gap-2.5 group-data-[expanded=true]/sidebar:px-3',
                                'bg-brand-saudi text-white border-brand-saudi' => $isActive,
                                'border-transparent text-ink-secondary hover:bg-surface hover:border-line hover:text-ink' => ! $isActive,
                            ])
                        >
                            <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="7" height="7" rx="1" />
                                <rect x="14" y="3" width="7" height="7" rx="1" />
                                <rect x="3" y="14" width="7" height="7" rx="1" />
                                <rect x="14" y="14" width="7" height="7" rx="1" />
                            </svg>
                            <span class="hidden truncate text-[13px] font-medium group-data-[expanded=true]/sidebar:inline">
                                {{ $item['label'] }}
                            </span>
                        </a>
                    @endforeach
                </div>

                <div class="my-3 h-px w-full bg-line"></div>

                {{-- Main Management Group --}}
                <div class="space-y-1">
                    @foreach ($mainNav as $item)
                        @php $isActive = $activeNav === $item['key']; @endphp
                        <a
                            href="{{ $item['href'] }}"
                            data-nav-item
                            data-active="{{ $isActive ? 'true' : 'false' }}"
                            title="{{ $item['label'] }}"
                            aria-label="{{ $item['label'] }}"
                            @class([
                                'ds-focus flex h-9 items-center rounded-nav border transition-all duration-150 justify-center group-data-[expanded=true]/sidebar:justify-start group-data-[expanded=true]/sidebar:gap-2.5 group-data-[expanded=true]/sidebar:px-3',
                                'bg-brand-saudi text-white border-brand-saudi' => $isActive,
                                'border-transparent text-ink-secondary hover:bg-surface hover:border-line hover:text-ink' => ! $isActive,
                            ])
                        >
                            @switch($item['icon'])
                                @case('library')
                                    <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="m16 6 4 14" />
                                        <path d="M12 6v14" />
                                        <path d="M8 8v12" />
                                        <path d="M4 4v16" />
                                    </svg>
                                    @break
                                @case('layers')
                                    <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <polygon points="12 2 2 7 12 12 22 7 12 2" />
                                        <polyline points="2 17 12 22 22 17" />
                                        <polyline points="2 12 12 17 22 12" />
                                    </svg>
                                    @break
                                @case('card')
                                    <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <rect width="20" height="14" x="2" y="5" rx="2" />
                                        <line x1="2" x2="22" y1="10" y2="10" />
                                    </svg>
                                    @break
                                @case('users')
                                    <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                        <circle cx="9" cy="7" r="4" />
                                        <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                        <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                    </svg>
                                    @break
                                @case('shield')
                                    <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10" />
                                        <path d="m9 12 2 2 4-4" />
                                    </svg>
                                    @break
                                @case('history')
                                    <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
                                        <path d="M3 3v5h5" />
                                        <path d="M12 7v5l4 2" />
                                    </svg>
                                    @break
                                @case('user')
                                    <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                                        <circle cx="12" cy="7" r="4" />
                                    </svg>
                                    @break
                            @endswitch

                            <span class="hidden truncate text-[13px] font-medium group-data-[expanded=true]/sidebar:inline">
                                {{ $item['label'] }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </nav>

            {{-- Bottom Sign Out Footer (Red Accent) --}}
            <div class="shrink-0 border-t border-line p-2.5">
                <button
                    type="button"
                    title="تسجيل الخروج"
                    aria-label="تسجيل الخروج"
                    class="ds-focus flex h-9 w-full items-center rounded-nav border border-transparent text-danger transition hover:border-red-200 hover:bg-danger-soft cursor-pointer justify-center group-data-[expanded=true]/sidebar:justify-start group-data-[expanded=true]/sidebar:gap-2.5 group-data-[expanded=true]/sidebar:px-3"
                >
                    <svg class="h-[18px] w-[18px] shrink-0 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                        <polyline points="16 17 21 12 16 7" />
                        <line x1="21" x2="9" y1="12" y2="12" />
                    </svg>
                    <span class="hidden truncate text-[13px] font-medium group-data-[expanded=true]/sidebar:inline">
                        تسجيل الخروج
                    </span>
                </button>
            </div>
        </aside>

        {{-- Main Content Column --}}
        <div
            id="app-scroll-container"
            class="flex min-w-0 flex-1 flex-col overflow-y-auto scroll-smooth no-scrollbar bg-surface/50"
        >
            {{-- Sticky Top Header Bar --}}
            <header
                id="app-navbar"
                class="sticky top-0 z-30 flex h-13 shrink-0 items-center justify-between gap-3 border-b border-line bg-canvas/95 px-4 backdrop-blur-md sm:px-5"
            >
                <div class="flex items-center gap-2.5">
                    <h2 class="text-sm font-semibold text-ink">{{ $title }}</h2>
                </div>

                <div class="flex flex-1 items-center justify-end gap-2.5 sm:gap-3">
                    {{-- Search Bar --}}
                    <form onsubmit="return false;" class="hidden sm:block w-full max-w-60">
                        <x-ui.search-input placeholder="ابحث في المكوّنات والألوان..." />
                    </form>

                    {{-- RTL / LTR Switcher --}}
                    <button
                        type="button"
                        data-dir-toggle
                        title="تبديل اتجاه الصفحة"
                        class="ds-focus inline-flex h-8 items-center rounded-control border border-line bg-surface px-2.5 text-xs font-medium text-ink-secondary transition hover:border-brand-saudi hover:text-brand-saudi cursor-pointer"
                    >
                        <span data-dir-label>{{ $dir === 'rtl' ? 'LTR' : 'RTL' }}</span>
                    </button>

                    {{-- Notification Bell --}}
                    <button
                        type="button"
                        aria-label="الإشعارات"
                        class="ds-focus relative inline-flex h-8 w-8 items-center justify-center rounded-control border border-line bg-surface text-ink transition hover:border-brand-saudi hover:text-brand-saudi cursor-pointer"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
                            <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
                        </svg>
                        <span class="absolute top-1.5 end-1.5 h-1.5 w-1.5 rounded-full bg-brand-saudi"></span>
                    </button>

                    {{-- User Profile Chip --}}
                    <div class="flex items-center gap-2 border-s border-line ps-2.5">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-[5px] bg-brand-saudi-soft border border-brand-saudi-border text-xs font-bold text-brand-saudi">
                            أع
                        </span>
                        <div class="hidden lg:block leading-tight">
                            <p class="text-xs font-semibold text-ink">أحمد العتيبي</p>
                            <p class="text-[11px] text-ink-muted" dir="ltr">@ahmed_cs</p>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Page Body --}}
            <main class="flex-1 px-4 py-4 sm:px-5">
                {{ $slot }}
            </main>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Sidebar Expand / Collapse (expanded by default, persisted in localStorage)
            const sidebar = document.getElementById('app-sidebar');
            const toggleBtns = document.querySelectorAll('[data-sidebar-toggle]');

            const setSidebarExpanded = (expanded) => {
                if (!sidebar) return;
                sidebar.dataset.expanded = expanded ? 'true' : 'false';
                toggleBtns.forEach((btn) => btn.setAttribute('aria-expanded', expanded ? 'true' : 'false'));
            };

            const savedState = localStorage.getItem('sidebar_expanded');
            if (savedState === 'false') {
                setSidebarExpanded(false);
            } else {
                setSidebarExpanded(true);
            }

            toggleBtns.forEach((btn) => {
                btn.addEventListener('click', () => {
                    const next = sidebar.dataset.expanded !== 'true';
                    setSidebarExpanded(next);
                    localStorage.setItem('sidebar_expanded', next ? 'true' : 'false');
                });
            });

            // Active state highlight when clicking sidebar nav links
            const navItems = document.querySelectorAll('[data-nav-item]');
            navItems.forEach((link) => {
                link.addEventListener('click', () => {
                    navItems.forEach((item) => {
                        const active = item === link;
                        item.dataset.active = active ? 'true' : 'false';
                        item.classList.toggle('bg-brand-saudi', active);
                        item.classList.toggle('text-white', active);
                        item.classList.toggle('border-brand-saudi', active);
                        item.classList.toggle('border-transparent', !active);
                        item.classList.toggle('text-ink-secondary', !active);
                        item.classList.toggle('hover:bg-surface', !active);
                        item.classList.toggle('hover:border-line', !active);
                        item.classList.toggle('hover:text-ink', !active);
                    });
                });
            });

            // Bookmark toggle interaction on course cards
            document.querySelectorAll('[data-bookmark-toggle]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const active = btn.getAttribute('aria-pressed') === 'true';
                    btn.setAttribute('aria-pressed', active ? 'false' : 'true');
                    const svg = btn.querySelector('svg');
                    if (svg) svg.setAttribute('fill', active ? 'none' : 'currentColor');
                });
            });

            // Live RTL / LTR preview switcher
            const dirBtn = document.querySelector('[data-dir-toggle]');
            const dirLabel = document.querySelector('[data-dir-label]');
            if (dirBtn) {
                dirBtn.addEventListener('click', () => {
                    const html = document.documentElement;
                    const nextDir = html.dir === 'rtl' ? 'ltr' : 'rtl';
                    html.dir = nextDir;
                    if (dirLabel) dirLabel.textContent = nextDir === 'rtl' ? 'LTR' : 'RTL';
                });
            }
        });
    </script>
</body>
</html>
