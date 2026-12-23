<x-platform :title="$post->title">
    <div class="mb-4">
        <a href="{{ route('teacher.news.index') }}" class="text-xs font-semibold text-brand-saudi hover:underline">← العودة إلى أخبار الموقع</a>
    </div>

    <article class="overflow-hidden rounded-card border border-line bg-canvas">
        @if($post->cover_path)
            <div class="max-h-80 w-full overflow-hidden border-b border-line bg-surface">
                <img src="{{ route('news.cover', $post) }}" alt="{{ $post->title }}" class="h-full w-full object-cover">
            </div>
        @endif

        <div class="p-5 sm:p-7">
            <div class="mb-3 flex flex-wrap items-center gap-2 text-xs">
                @if($post->is_pinned)
                    <x-ui.badge variant="saudi">مثبّت</x-ui.badge>
                @endif
                @if($post->category)
                    <x-ui.badge variant="mint">{{ $post->category->name }}</x-ui.badge>
                @endif
                <span class="text-ink-muted">{{ ($post->published_at ?? $post->created_at)?->format('Y/m/d') }}</span>
                @if($post->author)
                    <span class="text-ink-muted">· {{ $post->author->name }}</span>
                @endif
            </div>

            <h2 class="text-xl font-bold leading-snug text-ink break-words sm:text-2xl">{{ $post->title }}</h2>

            @if($post->excerpt)
                <p class="mt-3 rounded-control border border-line bg-surface px-4 py-3 text-sm font-medium text-ink-secondary leading-relaxed">
                    {{ $post->excerpt }}
                </p>
            @endif

            <div class="mt-5 whitespace-pre-line text-sm leading-8 text-ink break-words">{{ $post->body }}</div>
        </div>
    </article>

    @if($related->isNotEmpty())
        <section class="mt-6">
            <h3 class="ds-section-title mb-3">أخبار ذات صلة</h3>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                @foreach($related as $item)
                    <a href="{{ route('teacher.news.show', $item) }}" class="ds-focus rounded-card border border-line bg-canvas p-4 transition-colors hover:border-line-strong">
                        <span class="block text-[11px] text-ink-muted">{{ ($item->published_at ?? $item->created_at)?->format('Y/m/d') }}</span>
                        <strong class="mt-1 block text-sm font-bold text-ink break-words">{{ $item->title }}</strong>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</x-platform>
