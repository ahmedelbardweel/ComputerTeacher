<form method="get" action="{{ route('teacher.search') }}" class="flex items-center gap-2 mb-4 rounded-card border border-line bg-canvas p-2 sm:p-3">
    <div class="flex items-center gap-2 grow min-w-0">
        <span class="ps-2 hidden sm:block text-brand-saudi"><x-icon name="teacher.search"/></span>
        <input class="ds-focus h-9 px-2 min-w-0 w-full rounded-control text-sm placeholder:text-ink-muted" type="search" name="q" value="{{ request()->routeIs('teacher.search')?request('q'):'' }}" maxlength="150" required aria-label="البحث الشامل" placeholder="ابحث في المقررات والدروس والملفات…">
    </div>
    @if(request()->routeIs('teacher.search'))
        <input type="hidden" name="type" value="{{ $type }}">
    @endif
    <x-ui.button type="submit">بحث</x-ui.button>
</form>
