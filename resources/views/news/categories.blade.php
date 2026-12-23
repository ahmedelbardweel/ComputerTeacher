<x-platform title="تصنيفات الأخبار">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('news.index') }}" class="text-xs font-semibold text-brand-saudi hover:underline">← العودة إلى كل الأخبار</a>
        <x-ui.button variant="saudi" size="sm" :href="route('news.create')">
            <x-icon name="add"/> إضافة خبر
        </x-ui.button>
    </div>

    <div class="grid items-start gap-5 lg:grid-cols-[22rem_minmax(0,1fr)]">
        {{-- Add / Edit Category Form --}}
        <section class="rounded-card border border-line bg-canvas p-5">
            <h2 class="ds-section-title mb-1">{{ $editing ? 'تعديل التصنيف' : 'إضافة تصنيف جديد' }}</h2>
            <p class="mb-4 text-xs text-ink-muted">نظّم أخبار المنصة في تصنيفات واضحة ليسهل على المعلمين متابعتها.</p>

            <form
                method="post"
                action="{{ $editing ? route('news.categories.update', $editing) : route('news.categories.store') }}"
                class="grid gap-3.5"
            >
                @csrf
                @if($editing)
                    @method('PUT')
                @endif

                <div>
                    <label for="cat-name" class="mb-1.5 block text-xs font-bold text-ink">اسم التصنيف</label>
                    <input
                        id="cat-name"
                        name="name"
                        type="text"
                        required
                        maxlength="120"
                        value="{{ old('name', $editing?->name) }}"
                        placeholder="مثال: تحديثات المقررات، أخبار الرخصة المهنية، إعلانات عامة"
                        class="ds-focus h-10 w-full rounded-control border border-line bg-surface px-3 text-sm focus:border-brand-saudi focus:bg-canvas"
                    >
                </div>

                <div>
                    <label for="cat-position" class="mb-1.5 block text-xs font-bold text-ink">ترتيب العرض</label>
                    <input
                        id="cat-position"
                        name="position"
                        type="number"
                        min="0"
                        max="9999"
                        value="{{ old('position', $editing?->position ?? 0) }}"
                        placeholder="مثال: 1"
                        class="ds-focus h-10 w-full rounded-control border border-line bg-surface px-3 text-sm focus:border-brand-saudi focus:bg-canvas"
                    >
                </div>

                <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink">
                    <input type="checkbox" name="is_active" value="1" class="size-4 accent-brand-saudi" @checked(old('is_active', $editing?->is_active ?? true))>
                    تصنيف نشط وظاهر للمعلمين
                </label>

                <div class="flex items-center gap-2 pt-1">
                    <x-ui.button variant="saudi" type="submit" class="flex-1">
                        {{ $editing ? 'حفظ التعديل' : 'إضافة التصنيف' }}
                    </x-ui.button>
                    @if($editing)
                        <x-ui.button variant="outline" :href="route('news.categories')">إلغاء</x-ui.button>
                    @endif
                </div>
            </form>
        </section>

        {{-- Existing Categories Grid --}}
        <section class="rounded-card border border-line bg-canvas p-5">
            <div class="mb-4 flex items-center justify-between gap-2">
                <h2 class="ds-section-title">التصنيفات الحالية <span class="text-xs font-medium text-ink-muted tabular-nums">({{ $categories->count() }})</span></h2>
            </div>

            @if($categories->isNotEmpty())
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach($categories as $category)
                        <article class="flex flex-col justify-between gap-3 rounded-card border border-line bg-surface/40 p-4 transition-colors hover:border-line-strong">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h3 class="text-sm font-bold text-ink break-words">{{ $category->name }}</h3>
                                    <p class="mt-1 text-xs text-ink-muted tabular-nums">
                                        {{ $category->posts_count }} خبر · الترتيب {{ $category->position }}
                                    </p>
                                </div>
                                <x-ui.badge :variant="$category->is_active ? 'saudi' : 'warning'">
                                    {{ $category->is_active ? 'نشط' : 'مخفي' }}
                                </x-ui.badge>
                            </div>

                            <div class="flex items-center justify-end gap-1.5 border-t border-line pt-2.5">
                                <x-ui.button variant="outline" size="sm" :href="route('news.categories', ['edit' => $category->id])">
                                    <x-icon name="edit"/> تعديل
                                </x-ui.button>
                                <button
                                    type="button"
                                    data-delete="{{ route('news.categories.destroy', $category) }}"
                                    data-name="{{ $category->name }}"
                                    aria-label="حذف تصنيف {{ $category->name }}"
                                    class="ds-focus grid size-8 cursor-pointer place-items-center rounded-control border border-line bg-canvas text-danger transition hover:border-red-200 hover:bg-danger-soft [&_svg]:size-4"
                                >
                                    <x-icon name="trash"/>
                                </button>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="py-10 text-center">
                    <p class="text-sm font-medium text-ink-secondary">لا توجد تصنيفات أخبار مضافة بعد.</p>
                    <p class="mt-1 text-xs text-ink-muted">أضف تصنيفًا من النموذج الجانبي مثل «تحديثات المقررات» أو «إعلانات المنصة».</p>
                </div>
            @endif
        </section>
    </div>

    <x-confirm-delete/>
</x-platform>
