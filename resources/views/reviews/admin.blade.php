<x-platform title="آراء العملاء">
    {{-- KPI Summary --}}
    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach([
            ['إجمالي الآراء', $stats['total'], 'admin.support.index'],
            ['المنشورة والمعتمدة', $stats['approved'], 'check'],
            ['بانتظار المراجعة', $stats['pending'], 'pause'],
            ['متوسط التقييم', $stats['average'] . ' / 5', 'teacher.favorites'],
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

    <div class="grid items-start gap-5 lg:grid-cols-[23rem_minmax(0,1fr)]">
        {{-- Add / Edit Testimonial Form --}}
        <section class="rounded-card border border-line bg-canvas p-5">
            <h2 class="ds-section-title mb-1">{{ $editing ? 'تعديل رأي العميل' : 'إضافة رأي عميل جديد' }}</h2>
            <p class="mb-4 text-xs text-ink-muted">أضف تقييمات وشهادات المعلمين لعرضها في صفحة الموقع ولوحة المعلمين.</p>

            <form
                method="post"
                action="{{ $editing ? route('reviews.update', $editing) : route('reviews.store') }}"
                class="grid gap-3.5"
            >
                @csrf
                @if($editing)
                    @method('PUT')
                @endif

                <div>
                    <label for="rev-name" class="mb-1.5 block text-xs font-bold text-ink">اسم العميل / المعلم</label>
                    <input
                        id="rev-name"
                        name="author_name"
                        type="text"
                        required
                        maxlength="120"
                        value="{{ old('author_name', $editing?->author_name) }}"
                        placeholder="مثال: أ. خالد عبد الله الشهري"
                        class="ds-focus h-10 w-full rounded-control border border-line bg-surface px-3 text-sm focus:border-brand-saudi focus:bg-canvas"
                    >
                </div>

                <div>
                    <label for="rev-role" class="mb-1.5 block text-xs font-bold text-ink">الصفة أو المدرسة (اختياري)</label>
                    <input
                        id="rev-role"
                        name="author_role"
                        type="text"
                        maxlength="120"
                        value="{{ old('author_role', $editing?->author_role) }}"
                        placeholder="مثال: معلم تقنية رقمية · ثانوية الملك فهد"
                        class="ds-focus h-10 w-full rounded-control border border-line bg-surface px-3 text-sm focus:border-brand-saudi focus:bg-canvas"
                    >
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="rev-rating" class="mb-1.5 block text-xs font-bold text-ink">التقييم</label>
                        <select
                            id="rev-rating"
                            name="rating"
                            class="ds-focus h-10 w-full rounded-control border border-line bg-surface px-3 text-sm focus:border-brand-saudi focus:bg-canvas"
                        >
                            @for($stars = 5; $stars >= 1; $stars--)
                                <option value="{{ $stars }}" @selected((int) old('rating', $editing?->rating ?? 5) === $stars)>
                                    {{ $stars }} {{ $stars === 1 ? 'نجمة' : 'نجوم' }}
                                </option>
                            @endfor
                        </select>
                    </div>

                    <div>
                        <label for="rev-pos" class="mb-1.5 block text-xs font-bold text-ink">ترتيب العرض</label>
                        <input
                            id="rev-pos"
                            name="position"
                            type="number"
                            min="0"
                            max="9999"
                            value="{{ old('position', $editing?->position ?? 0) }}"
                            placeholder="مثال: 1"
                            class="ds-focus h-10 w-full rounded-control border border-line bg-surface px-3 text-sm focus:border-brand-saudi focus:bg-canvas"
                        >
                    </div>
                </div>

                <div>
                    <label for="rev-body" class="mb-1.5 block text-xs font-bold text-ink">نص الرأي</label>
                    <textarea
                        id="rev-body"
                        name="body"
                        rows="4"
                        required
                        maxlength="1500"
                        placeholder="مثال: منصة رائعة ومرتّبة، وفّرت عليّ وقتًا كبيرًا في التحضير والعروض التقديمية وأوراق العمل لجميع الصفوف..."
                        class="ds-focus w-full rounded-control border border-line bg-surface p-3 text-sm leading-relaxed focus:border-brand-saudi focus:bg-canvas"
                    >{{ old('body', $editing?->body) }}</textarea>
                </div>

                <div class="flex flex-col gap-2">
                    <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink">
                        <input type="checkbox" name="is_approved" value="1" class="size-4 accent-brand-saudi" @checked(old('is_approved', $editing?->is_approved ?? true))>
                        معتمد ومنشور للزوار والمعلمين
                    </label>
                    <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink">
                        <input type="checkbox" name="is_featured" value="1" class="size-4 accent-brand-saudi" @checked(old('is_featured', $editing?->is_featured))>
                        تثبيت كرأي مميّز في المقدمة
                    </label>
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <x-ui.button variant="saudi" type="submit" class="flex-1">
                        {{ $editing ? 'حفظ التعديلات' : 'إضافة الرأي' }}
                    </x-ui.button>
                    @if($editing)
                        <x-ui.button variant="outline" :href="route('reviews.index')">إلغاء</x-ui.button>
                    @endif
                </div>
            </form>
        </section>

        {{-- Reviews List & Filter --}}
        <section class="min-w-0">
            <form method="get" action="{{ route('reviews.index') }}" class="mb-4 flex flex-wrap items-center gap-2.5 rounded-card border border-line bg-canvas p-4">
                <input
                    type="search"
                    name="q"
                    value="{{ request('q') }}"
                    maxlength="120"
                    placeholder="ابحث باسم العميل أو نص الرأي..."
                    aria-label="البحث في آراء العملاء"
                    class="ds-focus h-9 min-w-44 flex-1 rounded-control border border-line bg-surface px-3 text-sm focus:border-brand-saudi focus:bg-canvas"
                >
                <select name="status" aria-label="حالة الاعتماد" class="ds-focus h-9 rounded-control border border-line bg-surface px-3 text-xs">
                    <option value="">كل الآراء</option>
                    <option value="approved" @selected(request('status') === 'approved')>معتمدة ومنشورة</option>
                    <option value="pending" @selected(request('status') === 'pending')>بانتظار المراجعة</option>
                </select>
                <x-ui.button variant="obsidian" size="sm" type="submit">تصفية</x-ui.button>
                @if(request()->anyFilled(['q', 'status']))
                    <a href="{{ route('reviews.index') }}" class="text-xs font-semibold text-brand-saudi hover:underline">مسح</a>
                @endif
            </form>

            @if($reviews->isNotEmpty())
                <div class="grid grid-cols-1 gap-3.5 md:grid-cols-2">
                    @foreach($reviews as $review)
                        <article class="flex flex-col justify-between gap-3 rounded-card border border-line bg-canvas p-4 transition-colors hover:border-line-strong">
                            <div>
                                <div class="mb-2.5 flex items-start justify-between gap-2">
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
                                    <div class="flex shrink-0 items-center gap-1">
                                        <x-ui.badge :variant="$review->is_approved ? 'saudi' : 'warning'">
                                            {{ $review->is_approved ? 'منشور' : 'بانتظار المراجعة' }}
                                        </x-ui.badge>
                                        @if($review->is_featured)
                                            <x-ui.badge variant="mint">مميّز</x-ui.badge>
                                        @endif
                                    </div>
                                </div>

                                {{-- Star Rating Row --}}
                                <div class="mb-2 flex items-center gap-0.5 text-amber-500" aria-label="تقييم {{ $review->rating }} من 5">
                                    @for($i = 1; $i <= 5; $i++)
                                        <span class="[&_svg]:size-3.5 {{ $i <= $review->rating ? '[&_svg]:fill-current' : 'text-line-strong' }}">
                                            <x-icon name="teacher.favorites"/>
                                        </span>
                                    @endfor
                                </div>

                                <p class="text-xs leading-relaxed text-ink-secondary break-words">{{ $review->body }}</p>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3">
                                <span class="text-[11px] text-ink-muted">{{ $review->created_at?->format('Y/m/d') }}</span>
                                <div class="flex items-center gap-1.5">
                                    <form method="post" action="{{ route('reviews.toggle', $review) }}">
                                        @csrf
                                        @method('PUT')
                                        <x-ui.button variant="{{ $review->is_approved ? 'outline' : 'saudi' }}" size="sm" type="submit">
                                            {{ $review->is_approved ? 'إخفاء' : 'اعتماد ونشر' }}
                                        </x-ui.button>
                                    </form>
                                    <x-ui.button variant="outline" size="sm" :href="route('reviews.index', ['edit' => $review->id])">
                                        <x-icon name="edit"/>
                                    </x-ui.button>
                                    <button
                                        type="button"
                                        data-delete="{{ route('reviews.destroy', $review) }}"
                                        data-name="{{ $review->author_name }}"
                                        aria-label="حذف رأي {{ $review->author_name }}"
                                        class="ds-focus grid size-8 cursor-pointer place-items-center rounded-control border border-line bg-canvas text-danger transition hover:border-red-200 hover:bg-danger-soft [&_svg]:size-4"
                                    >
                                        <x-icon name="trash"/>
                                    </button>
                                </div>
                            </div>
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
                    <p class="text-sm font-semibold text-ink">لا توجد آراء عملاء مطابقة بعد</p>
                    <p class="mt-1 text-xs text-ink-muted">يمكنك إضافة رأي جديد من النموذج الجانبي أو انتظار تقييمات المعلمين.</p>
                </div>
            @endif
        </section>
    </div>

    <x-confirm-delete/>
</x-platform>
