<x-platform :title="$post->exists ? 'تعديل خبر' : 'إضافة خبر'">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('news.index') }}" class="text-xs font-semibold text-brand-saudi hover:underline">← العودة إلى كل الأخبار</a>
        <x-ui.button variant="outline" size="sm" :href="route('news.categories')">
            <x-icon name="categories"/> إدارة تصنيفات الأخبار
        </x-ui.button>
    </div>

    <form
        method="post"
        action="{{ $post->exists ? route('news.update', $post) : route('news.store') }}"
        enctype="multipart/form-data"
        class="grid gap-5 rounded-card border border-line bg-canvas p-5 sm:p-6"
    >
        @csrf
        @if($post->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 md:grid-cols-2">
            <div class="md:col-span-2">
                <label for="news-title" class="mb-1.5 block text-xs font-bold text-ink">عنوان الخبر</label>
                <input
                    id="news-title"
                    name="title"
                    type="text"
                    required
                    maxlength="190"
                    value="{{ old('title', $post->title) }}"
                    placeholder="مثال: إضافة عروض واختبارات الفصل الدراسي الأول لمقررات التقنية الرقمية"
                    class="ds-focus h-10 w-full rounded-control border border-line bg-surface px-3.5 text-sm focus:border-brand-saudi focus:bg-canvas"
                >
            </div>

            <div>
                <label for="news-category" class="mb-1.5 block text-xs font-bold text-ink">تصنيف الخبر</label>
                <select
                    id="news-category"
                    name="news_category_id"
                    class="ds-focus h-10 w-full rounded-control border border-line bg-surface px-3 text-sm focus:border-brand-saudi focus:bg-canvas"
                >
                    <option value="">بدون تصنيف محدد</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('news_category_id', $post->news_category_id) == $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="news-published-at" class="mb-1.5 block text-xs font-bold text-ink">تاريخ النشر (اختياري)</label>
                <input
                    id="news-published-at"
                    name="published_at"
                    type="datetime-local"
                    value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}"
                    class="ds-focus h-10 w-full rounded-control border border-line bg-surface px-3 text-sm focus:border-brand-saudi focus:bg-canvas"
                >
                <p class="mt-1 text-[11px] text-ink-muted">اتركه فارغًا للنشر الفوري عند تفعيل خيار النشر.</p>
            </div>
        </div>

        <div>
            <label for="news-excerpt" class="mb-1.5 block text-xs font-bold text-ink">ملخص قصير للخبر (اختياري)</label>
            <textarea
                id="news-excerpt"
                name="excerpt"
                rows="2"
                maxlength="400"
                placeholder="مثال: تم رفع كافة العروض التقديمية وأوراق العمل ونماذج الاختبارات الفترية المحدثة للعام الدراسي الجديد..."
                class="ds-focus w-full rounded-control border border-line bg-surface p-3 text-sm focus:border-brand-saudi focus:bg-canvas"
            >{{ old('excerpt', $post->excerpt) }}</textarea>
        </div>

        <div>
            <label for="news-body" class="mb-1.5 block text-xs font-bold text-ink">تفاصيل الخبر</label>
            <textarea
                id="news-body"
                name="body"
                rows="8"
                required
                maxlength="20000"
                placeholder="اكتب نص الخبر الكامل والتفاصيل والروابط المهمة للمعلمين..."
                class="ds-focus w-full rounded-control border border-line bg-surface p-3.5 text-sm leading-relaxed focus:border-brand-saudi focus:bg-canvas"
            >{{ old('body', $post->body) }}</textarea>
        </div>

        <div class="rounded-control border border-line bg-surface/60 p-4">
            <label for="news-cover" class="mb-1.5 block text-xs font-bold text-ink">صورة الغلاف (اختياري)</label>
            @if($post->cover_path)
                <div class="mb-3 flex flex-wrap items-center gap-3">
                    <img src="{{ route('news.cover', $post) }}" alt="{{ $post->title }}" class="h-20 w-32 rounded-control border border-line object-cover">
                    <label class="flex cursor-pointer items-center gap-2 text-xs text-danger">
                        <input type="checkbox" name="remove_cover" value="1" class="size-4 accent-danger">
                        حذف صورة الغلاف الحالية
                    </label>
                </div>
            @endif
            <input
                id="news-cover"
                name="cover"
                type="file"
                accept=".jpg,.jpeg,.png,.webp"
                class="ds-focus block w-full text-xs text-ink-secondary file:me-3 file:cursor-pointer file:rounded-control file:border file:border-line file:bg-canvas file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-ink hover:file:border-line-strong"
            >
            <p class="mt-1.5 text-[11px] text-ink-muted">الصيغ المدعومة: JPG، PNG، WebP بحد أقصى 4 ميجابايت.</p>
        </div>

        <div class="flex flex-wrap items-center gap-5 border-t border-line pt-4">
            <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink">
                <input type="checkbox" name="is_published" value="1" class="size-4 accent-brand-saudi" @checked(old('is_published', $post->is_published ?? true))>
                نشر الخبر للمستخدمين
            </label>
            <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink">
                <input type="checkbox" name="is_pinned" value="1" class="size-4 accent-brand-saudi" @checked(old('is_pinned', $post->is_pinned))>
                تثبيت الخبر في أعلى القائمة
            </label>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line pt-4">
            <x-ui.button variant="outline" :href="route('news.index')">إلغاء</x-ui.button>
            <x-ui.button variant="saudi" type="submit">
                {{ $post->exists ? 'حفظ التعديلات' : 'نشر الخبر' }}
            </x-ui.button>
        </div>
    </form>
</x-platform>
