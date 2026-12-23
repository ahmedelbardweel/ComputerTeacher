<x-platform title="أخبار الموقع">
    {{-- Filter Bar & Category Chips --}}
    <section class="mb-5 rounded-card border border-line bg-canvas p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="ds-section-title">أخبار وتحديثات الموقع</h2>
                <p class="mt-0.5 text-xs text-ink-muted">تابع آخر الإضافات، التحديثات التعليمية، وإعلانات منصة معلم الحاسب.</p>
            </div>
            <form method="get" action="{{ route('teacher.news.index') }}" class="flex items-center gap-2">
                @if(request()->filled('category'))
                    <input type="hidden" name="category" value="{{ request('category') }}">
                @endif
                <input
                    type="search"
                    name="q"
                    value="{{ request('q') }}"
                    maxlength="120"
                    placeholder="ابحث في أخبار الموقع..."
                    aria-label="البحث في أخبار الموقع"
                    class="ds-focus h-9 w-52 rounded-control border border-line bg-surface px-3 text-sm focus:border-brand-saudi focus:bg-canvas sm:w-64"
                >
                <x-ui.button variant="saudi" size="sm" type="submit">بحث</x-ui.button>
            </form>
        </div>

        @if($categories->isNotEmpty())
            <div class="mt-3.5 flex flex-wrap items-center gap-2 border-t border-line pt-3.5">
                <a
                    href="{{ route('teacher.news.index', request()->only('q')) }}"
                    @class([
                        'ds-focus rounded-control border px-3 py-1.5 text-xs font-bold transition-colors',
                        'border-brand-saudi bg-brand-saudi text-white' => ! request()->filled('category'),
                        'border-line bg-surface text-ink-secondary hover:border-line-strong' => request()->filled('category'),
                    ])
                >
                    كل الأخبار
                </a>
                @foreach($categories as $category)
                    @php $active = (int) request('category') === $category->id; @endphp
                    <a
                        href="{{ route('teacher.news.index', request()->only('q') + ['category' => $category->id]) }}"
                        @class([
                            'ds-focus rounded-control border px-3 py-1.5 text-xs font-bold transition-colors',
                            'border-brand-saudi bg-brand-saudi text-white' => $active,
                            'border-line bg-surface text-ink-secondary hover:border-line-strong' => ! $active,
                        ])
                    >
                        {{ $category->name }}
                        <span @class(['ms-1 tabular-nums', 'text-white/80' => $active, 'text-ink-muted' => ! $active])>({{ $category->posts_count }})</span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    @if($posts->isNotEmpty())
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach($posts as $post)
                <article class="flex flex-col overflow-hidden rounded-card border border-line bg-canvas transition-colors hover:border-line-strong">
                    @if($post->cover_path)
                        <a href="{{ route('teacher.news.show', $post) }}" class="block h-44 w-full overflow-hidden border-b border-line bg-surface">
                            <img src="{{ route('news.cover', $post) }}" alt="{{ $post->title }}" class="h-full w-full object-cover">
                        </a>
                    @endif

                    <div class="flex flex-1 flex-col p-4">
                        <div class="mb-2 flex flex-wrap items-center gap-1.5">
                            @if($post->is_pinned)
                                <x-ui.badge variant="saudi">مثبّت</x-ui.badge>
                            @endif
                            @if($post->category)
                                <x-ui.badge variant="mint">{{ $post->category->name }}</x-ui.badge>
                            @endif
                            <span class="ms-auto text-[11px] text-ink-muted">{{ ($post->published_at ?? $post->created_at)?->format('Y/m/d') }}</span>
                        </div>

                        <h3 class="text-sm font-bold leading-snug text-ink break-words">
                            <a href="{{ route('teacher.news.show', $post) }}" class="ds-focus hover:text-brand-saudi">
                                {{ $post->title }}
                            </a>
                        </h3>
                        <p class="mt-2 line-clamp-3 text-xs leading-relaxed text-ink-secondary break-words">
                            {{ $post->excerpt ?: Str::limit(strip_tags($post->body), 150) }}
                        </p>

                        <div class="mt-4 pt-3 border-t border-line flex justify-end">
                            <x-ui.button variant="outline" size="sm" :href="route('teacher.news.show', $post)">
                                قراءة الخبر <x-icon name="arrow"/>
                            </x-ui.button>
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
            <p class="text-sm font-medium text-ink-secondary">لا توجد أخبار منشورة مطابقة حاليًا.</p>
        </div>
    @endif
</x-platform>
