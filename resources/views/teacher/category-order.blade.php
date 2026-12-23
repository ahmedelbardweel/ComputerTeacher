<x-platform title="تخصيص أقسام المقرر">
    <section class="rounded-card bg-canvas border border-line p-4 sm:p-5">
        <div class="flex items-center justify-between gap-3 mb-4 flex-wrap">
            <p class="text-sm text-ink-secondary leading-6">{{ $course->name }} · اسحب القسم أو استخدم الأسهم. تثبّت الأقسام في الأعلى ويُحفظ الترتيب تلقائيًا.</p>
            <form action="{{ route('teacher.categories.reset',$course) }}" method="post" onsubmit="return confirm('إلغاء التخصيص وإظهار كل الأقسام؟')">
                @csrf @method('DELETE')
                <x-ui.button type="submit" variant="outline" size="sm">استعادة الافتراضي</x-ui.button>
            </form>
        </div>
        <form action="{{ route('teacher.categories.save',$course) }}" method="post">
            @csrf @method('PUT')
            <ol data-course-order data-autosave class="space-y-2">
                @forelse($categories as $category)
                    <li draggable="true" class="flex flex-wrap gap-3 items-center border border-line rounded-control p-3 bg-canvas hover:border-line-strong data-[dragging=true]:bg-brand-saudi-soft">
                        <input type="hidden" name="order[]" value="{{ $category->id }}">
                        <span class="text-ink-muted cursor-grab" aria-hidden="true"><x-icon name="move"/></span>
                        <div class="flex-1 min-w-0 basis-36">
                            <h2 class="text-sm font-medium break-words">{{ $category->name }}</h2>
                            <p class="text-xs text-ink-secondary mt-1">{{ $category->files_count }} ملف</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-xs">
                            <label class="inline-flex items-center gap-2 cursor-pointer"><input type="checkbox" class="size-4 accent-brand-saudi" name="pinned[]" value="{{ $category->id }}" @checked($category->pinned)>تثبيت</label>
                            <label class="inline-flex items-center gap-2 cursor-pointer"><input type="checkbox" class="size-4 accent-brand-saudi" name="hidden[]" value="{{ $category->id }}" @checked($category->hidden)>إخفاء</label>
                            <div class="flex gap-1">
                                <x-ui.button variant="outline" size="sm" data-move="up" aria-label="تحريك {{ $category->name }} للأعلى"><span class="text-base">↑</span></x-ui.button>
                                <x-ui.button variant="outline" size="sm" data-move="down" aria-label="تحريك {{ $category->name }} للأسفل"><span class="text-base">↓</span></x-ui.button>
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="py-8 text-center text-ink-secondary">لا توجد أقسام متاحة لترتيبها.</li>
                @endforelse
            </ol>
            <p class="mt-3 text-sm text-brand-saudi" data-position-status aria-live="polite"></p>
            <div class="mt-5 flex gap-2">
                <x-ui.button type="submit" :disabled="$categories->isEmpty()">حفظ والعودة</x-ui.button>
                <x-ui.button variant="outline" :href="route('teacher.course',$course)">رجوع</x-ui.button>
            </div>
        </form>
    </section>
</x-platform>
