<x-platform title="أخبار الموقع">
    {{-- Quick KPI Cards --}}
    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach([
            ['إجمالي الأخبار', $stats['total'], 'news'],
            ['المنشورة', $stats['published'], 'check'],
            ['المسودات', $stats['draft'], 'pause'],
            ['تصنيفات الأخبار', $stats['categories'], 'categories'],
        ] as [$label, $value, $icon])
            <div class="flex items-center gap-3 rounded-card border border-line bg-canvas p-4">
                <span class="grid size-10 shrink-0 place-items-center rounded-nav border border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi [&_svg]:size-5">
                    <x-icon :name="$icon"/>
                </span>
                <div class="min-w-0">
                    <strong class="block text-lg font-bold leading-none text-ink tabular-nums">{{ $value }}</strong>
                    <span class="mt-1 block truncate text-xs text-ink-muted">{{ $label }}</span>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Top Actions & Search Filter Bar --}}
    <section class="mb-5 rounded-card border border-line bg-canvas p-4">
        <div class="mb-3.5 flex flex-wrap items-center justify-between gap-2.5">
            <div>
                <h2 class="ds-section-title">كل الأخبار</h2>
                <p class="mt-0.5 text-xs text-ink-muted">أضف وعدّل أخبار المنصة والتحديثات التي تظهر للمعلمين.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button variant="outline" size="sm" :href="route('news.categories')">
                    <x-icon name="categories"/> تصنيفات الأخبار
                </x-ui.button>
                <x-ui.button variant="saudi" size="sm" :href="route('news.create')">
                    <x-icon name="add"/> إضافة خبر
                </x-ui.button>
            </div>
        </div>

        <form method="get" action="{{ route('news.index') }}" class="flex flex-wrap items-center gap-2.5 border-t border-line pt-3.5">
            <input
                type="search"
                name="q"
                value="{{ request('q') }}"
                maxlength="120"
                placeholder="ابحث بعنوان الخبر أو محتواه..."
                aria-label="البحث في الأخبار"
                class="ds-focus h-9 min-w-48 flex-1 rounded-control border border-line bg-surface px-3 text-sm focus:border-brand-saudi focus:bg-canvas"
            >
            <select name="category" aria-label="التصنيف" class="ds-focus h-9 max-w-full rounded-control border border-line bg-surface px-3 text-xs sm:max-w-48">
                <option value="">كل التصنيفات</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <select name="status" aria-label="حالة النشر" class="ds-focus h-9 rounded-control border border-line bg-surface px-3 text-xs">
                <option value="">كل الحالات</option>
                <option value="published" @selected(request('status') === 'published')>منشور</option>
                <option value="draft" @selected(request('status') === 'draft')>مسودة</option>
            </select>
            <x-ui.button variant="obsidian" size="sm" type="submit">تصفية</x-ui.button>
            @if(request()->anyFilled(['q', 'category', 'status']))
                <a href="{{ route('news.index') }}" class="text-xs font-semibold text-brand-saudi hover:underline">مسح</a>
            @endif
        </form>
    </section>

    {{-- News Cards Grid --}}
    @if($posts->isNotEmpty())
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach($posts as $post)
                <article class="flex flex-col overflow-hidden rounded-card border border-line bg-canvas transition-colors hover:border-line-strong">
                    @if($post->cover_path)
                        <div class="h-40 w-full overflow-hidden border-b border-line bg-surface">
                            <img src="{{ route('news.cover', $post) }}" alt="{{ $post->title }}" class="h-full w-full object-cover">
                        </div>
                    @endif

                    <div class="flex flex-1 flex-col p-4">
                        <div class="mb-2.5 flex flex-wrap items-center gap-1.5">
                            <x-ui.badge :variant="$post->is_published ? 'saudi' : 'warning'">
                                {{ $post->is_published ? 'منشور' : 'مسودة' }}
                            </x-ui.badge>
                            @if($post->is_pinned)
                                <x-ui.badge variant="mint">مثبّت</x-ui.badge>
                            @endif
                            @if($post->category)
                                <span class="rounded-control border border-line bg-surface px-2 py-0.5 text-[11px] font-medium text-ink-secondary">
                                    {{ $post->category->name }}
                                </span>
                            @endif
                        </div>

                        <h3 class="text-sm font-bold leading-snug text-ink break-words">{{ $post->title }}</h3>
                        <p class="mt-1.5 line-clamp-3 text-xs leading-relaxed text-ink-secondary break-words">
                            {{ $post->excerpt ?: Str::limit(strip_tags($post->body), 140) }}
                        </p>

                        <div class="mt-auto flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3 mt-4 text-[11px] text-ink-muted">
                            <span>{{ ($post->published_at ?? $post->created_at)?->format('Y/m/d') }}</span>
                            <div class="flex items-center gap-1.5">
                                <x-ui.button variant="outline" size="sm" :href="route('news.edit', $post)">
                                    <x-icon name="edit"/> تعديل
                                </x-ui.button>
                                <button
                                    type="button"
                                    data-delete="{{ route('news.destroy', $post) }}"
                                    data-name="{{ $post->title }}"
                                    aria-label="حذف {{ $post->title }}"
                                    class="ds-focus grid size-8 cursor-pointer place-items-center rounded-control border border-line bg-canvas text-danger transition hover:border-red-200 hover:bg-danger-soft [&_svg]:size-4"
                                >
                                    <x-icon name="trash"/>
                                </button>
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-4">
            <x-pages :items="$posts"/>
        </div>
    @else
        <div class="rounded-card border border-line bg-canvas py-12 text-center">
            <span class="mx-auto mb-3 grid size-12 place-items-center rounded-nav border border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi">
                <x-icon name="news"/>
            </span>
            <p class="text-sm font-semibold text-ink">لا توجد أخبار مطابقة حاليًا</p>
            <p class="mt-1 text-xs text-ink-muted">ابدأ بإضافة أول خبر أو إعلان لمستخدمي المنصة.</p>
            <div class="mt-4">
                <x-ui.button variant="saudi" size="sm" :href="route('news.create')">
                    <x-icon name="add"/> إضافة خبر جديد
                </x-ui.button>
            </div>
        </div>
    @endif

    <x-confirm-delete/>
</x-platform>
