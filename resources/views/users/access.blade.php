<x-platform title="تفعيل المقررات">
    <a class="text-brand-saudi text-xs font-semibold inline-flex items-center gap-1.5 mb-4 hover:underline" href="{{ route('users.index') }}">
        <span class="rotate-180"><x-icon name="arrow"/></span> العودة للمستخدمين
    </a>

    <section class="bg-canvas p-4 sm:p-5 rounded-card border border-line">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-line">
            <div class="min-w-0">
                <h2 class="ds-section-title break-words">{{ $user->name }}</h2>
                <bdi class="text-ink-secondary text-xs">{{ $user->email }}</bdi>
            </div>
        </div>

        <p class="mt-4 border border-brand-saudi-border bg-brand-saudi-soft p-3.5 rounded-control text-xs text-ink-secondary leading-6">
            يتيح التفعيل تحميل ملفات المشتركين لهذا الفصل والملفات المشتركة للمقرر خلال فترة الفصل فقط. يمكنك إلغاء التفعيل في أي وقت.
        </p>

        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
            @forelse($offerings as $offering)
                @php
                    $course = $offering->course;
                    $term = $offering->term;
                    $enabled = $course->is_active && $course->grade->is_active && $course->grade->stage->is_active && $term->is_active && $term->academicYear->is_active;
                    $current = today()->toDateString() >= $term->starts_on && today()->toDateString() <= $term->ends_on;
                    $topBar = (! $enabled || ! $current)
                        ? 'bg-warning'
                        : ($offering->granted ? 'bg-brand-saudi' : 'bg-brand-saudi/25');
                @endphp
                <article class="flex flex-col overflow-hidden rounded-card border border-line bg-canvas transition-all hover:border-line-strong min-w-0">
                    <div class="flex flex-1 flex-col gap-3.5 p-4">
                        {{-- Top Row: Icon + Status Badge --}}
                        <div class="flex items-start justify-between gap-2">
                            <span class="size-10 shrink-0 grid place-items-center rounded-nav border border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi">
                                <x-icon name="courses"/>
                            </span>
                            <div class="flex flex-wrap items-center justify-end gap-1.5">
                                @if(!$enabled || !$current)
                                    <x-ui.badge variant="warning">{{ !$enabled ? 'غير نشط' : 'خارج فترة الفصل' }}</x-ui.badge>
                                @elseif($offering->granted)
                                    <x-ui.badge variant="saudi">مفعّل</x-ui.badge>
                                @else
                                    <x-ui.badge variant="mint">غير مفعّل</x-ui.badge>
                                @endif
                            </div>
                        </div>

                        {{-- Course Title & Stage/Grade --}}
                        <div class="min-w-0">
                            <h3 class="text-base font-bold text-ink break-words">{{ $course->name }}</h3>
                            <p class="mt-0.5 text-xs text-ink-secondary break-words">{{ $course->grade->stage->name }} · {{ $course->grade->name }}</p>
                        </div>

                        {{-- Term Info Box --}}
                        <div class="mt-auto rounded-control border border-line bg-surface px-3 py-2.5 text-center">
                            <strong class="block text-xs font-bold text-ink">{{ $term->academicYear->name }} · {{ $term->name }}</strong>
                            <span class="mt-1 block text-[11px] text-ink-muted tabular-nums"><bdi dir="ltr">{{ $term->starts_on }} — {{ $term->ends_on }}</bdi></span>
                        </div>

                        {{-- Action Button --}}
                        <form method="post" action="{{ route('users.access', [$user, $offering]) }}">
                            @csrf
                            @if($offering->granted) @method('DELETE') @endif
                            <x-ui.button type="submit" size="sm" full :variant="$offering->granted ? 'outline' : 'saudi'">
                                {{ $offering->granted ? 'إلغاء التفعيل' : 'تفعيل المقرر' }}
                            </x-ui.button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="col-span-full py-10 text-center text-sm text-ink-secondary">
                    اربط المقرر بفصل دراسي من <a href="{{ route('academics.index','courses') }}" class="font-semibold text-brand-saudi hover:underline">الهيكل الدراسي</a> أولًا.
                </div>
            @endforelse
        </div>
        <x-pages :items="$offerings"/>
    </section>
</x-platform>
