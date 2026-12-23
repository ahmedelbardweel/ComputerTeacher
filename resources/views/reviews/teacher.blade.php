<x-platform title="آراء العملاء">
    {{-- Top Summary Banner --}}
    <section class="mb-5 flex flex-wrap items-center justify-between gap-4 rounded-card border border-brand-saudi-deep/30 bg-brand-saudi px-5 py-4 text-white sm:px-6">
        <div class="min-w-0">
            <h2 class="text-xl font-bold sm:text-2xl">آراء وتقييمات المعلمين</h2>
            <p class="mt-1 text-xs text-white/85 sm:text-sm">شاركنا تجربتك مع منصة معلم الحاسب واطّلع على آراء زملائك المعلمين.</p>
        </div>
        <div class="grid grid-cols-2 gap-2.5 text-center shrink-0">
            <div class="rounded-control border border-white/15 bg-white/10 px-4 py-2">
                <strong class="block text-lg font-bold leading-none tabular-nums">{{ $summary['average'] }} / 5</strong>
                <span class="mt-1 block text-[11px] text-white/80">متوسط التقييم</span>
            </div>
            <div class="rounded-control border border-white/15 bg-white/10 px-4 py-2">
                <strong class="block text-lg font-bold leading-none tabular-nums">{{ $summary['count'] }}</strong>
                <span class="mt-1 block text-[11px] text-white/80">رأي معتمد</span>
            </div>
        </div>
    </section>

    <div class="grid items-start gap-5 lg:grid-cols-[22rem_minmax(0,1fr)]">
        {{-- Teacher Review Submission Form --}}
        <section class="rounded-card border border-line bg-canvas p-5">
            <div class="mb-3 flex items-center justify-between gap-2">
                <h3 class="ds-section-title">{{ $myReview ? 'تحديث تقييمك' : 'شاركنا رأيك' }}</h3>
                @if($myReview)
                    <x-ui.badge :variant="$myReview->is_approved ? 'saudi' : 'warning'">
                        {{ $myReview->is_approved ? 'منشور' : 'قيد المراجعة' }}
                    </x-ui.badge>
                @endif
            </div>
            <p class="mb-4 text-xs text-ink-muted">رأيك يساعدنا على تطوير المنصة وتقديم محتوى أفضل لجميع معلمي الحاسب.</p>

            <form method="post" action="{{ route('teacher.reviews.store') }}" class="grid gap-3.5">
                @csrf

                <div>
                    <label for="teacher-rev-role" class="mb-1.5 block text-xs font-bold text-ink">الصفة أو المرحلة (اختياري)</label>
                    <input
                        id="teacher-rev-role"
                        name="author_role"
                        type="text"
                        maxlength="120"
                        value="{{ old('author_role', $myReview?->author_role) }}"
                        placeholder="مثال: معلم مهارات رقمية · المرحلة المتوسطة"
                        class="ds-focus h-10 w-full rounded-control border border-line bg-surface px-3 text-sm focus:border-brand-saudi focus:bg-canvas"
                    >
                </div>

                <div>
                    <label for="teacher-rev-rating" class="mb-1.5 block text-xs font-bold text-ink">تقييمك للمنصة</label>
                    <select
                        id="teacher-rev-rating"
                        name="rating"
                        class="ds-focus h-10 w-full rounded-control border border-line bg-surface px-3 text-sm focus:border-brand-saudi focus:bg-canvas"
                    >
                        @for($stars = 5; $stars >= 1; $stars--)
                            <option value="{{ $stars }}" @selected((int) old('rating', $myReview?->rating ?? 5) === $stars)>
                                {{ str_repeat('★', $stars) }} ({{ $stars }} من 5)
                            </option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label for="teacher-rev-body" class="mb-1.5 block text-xs font-bold text-ink">تجربتك مع المنصة</label>
                    <textarea
                        id="teacher-rev-body"
                        name="body"
                        rows="4"
                        required
                        minlength="10"
                        maxlength="1500"
                        placeholder="اكتب رأيك حول جودة الملفات، سهولة التصفح، وتنظيم المقررات..."
                        class="ds-focus w-full rounded-control border border-line bg-surface p-3 text-sm leading-relaxed focus:border-brand-saudi focus:bg-canvas"
                    >{{ old('body', $myReview?->body) }}</textarea>
                </div>

                <x-ui.button variant="saudi" type="submit" full>
                    {{ $myReview ? 'تحديث الرأي وإرساله للمراجعة' : 'إرسال الرأي' }}
                </x-ui.button>
            </form>
        </section>

        {{-- Approved Reviews Grid --}}
        <section class="min-w-0">
            @if($reviews->isNotEmpty())
                <div class="grid grid-cols-1 gap-3.5 md:grid-cols-2">
                    @foreach($reviews as $review)
                        <article class="flex flex-col justify-between gap-3 rounded-card border border-line bg-canvas p-4 transition-colors hover:border-line-strong">
                            <div>
                                <div class="mb-2.5 flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="grid size-9 shrink-0 place-items-center rounded-control border border-brand-saudi-border bg-brand-saudi-soft text-xs font-bold text-brand-saudi">
                                            {{ mb_substr($review->author_name, 0, 1) }}
                                        </span>
                                        <div class="min-w-0">
                                            <h3 class="truncate text-sm font-bold text-ink">{{ $review->author_name }}</h3>
                                            @if($review->author_role)
                                                <p class="truncate text-[11px] text-ink-muted">{{ $review->author_role }}</p>
                                            @endif
                                        </div>
                                    </div>
                                    @if($review->is_featured)
                                        <x-ui.badge variant="mint">مميّز</x-ui.badge>
                                    @endif
                                </div>

                                <div class="mb-2 flex items-center gap-0.5 text-amber-500" aria-label="تقييم {{ $review->rating }} من 5">
                                    @for($i = 1; $i <= 5; $i++)
                                        <span class="[&_svg]:size-3.5 {{ $i <= $review->rating ? '[&_svg]:fill-current' : 'text-line-strong' }}">
                                            <x-icon name="teacher.favorites"/>
                                        </span>
                                    @endfor
                                </div>

                                <p class="text-xs leading-7 text-ink-secondary break-words">{{ $review->body }}</p>
                            </div>

                            <span class="border-t border-line pt-2.5 text-[11px] text-ink-muted">{{ $review->created_at?->format('Y/m/d') }}</span>
                        </article>
                    @endforeach
                </div>

                <div class="mt-4">
                    <x-pages :items="$reviews"/>
                </div>
            @else
                <div class="rounded-card border border-line bg-canvas py-12 text-center">
                    <span class="mx-auto mb-3 grid size-12 place-items-center rounded-nav border border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi">
                        <x-icon name="teacher.favorites"/>
                    </span>
                    <p class="text-sm font-medium text-ink-secondary">كن أول من يشاركنا رأيه وتجربته مع المنصة!</p>
                </div>
            @endif
        </section>
    </div>
</x-platform>
