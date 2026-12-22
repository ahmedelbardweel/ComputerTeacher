<x-platform title="تفعيل المقررات">
    <a class="text-brand-cobalt inline-flex items-center gap-2 mb-5" href="{{ route('users.index') }}">
        <span class="rotate-180"><x-icon name="arrow"/></span> العودة للمستخدمين
    </a>
    <section class="bg-white p-6 sm:p-8 rounded-card border border-line">
        <h2 class="ds-section-title break-words">{{ $user->name }}</h2>
        <bdi class="text-ink-secondary text-sm">{{ $user->email }}</bdi>
        <p class="mt-4 bg-brand-cobalt-soft p-4 rounded-control text-ink-secondary">
            يتيح التفعيل تحميل ملفات المشتركين لهذا الفصل والملفات المشتركة للمقرر خلال فترة الفصل فقط. يمكنك إلغاء التفعيل في أي وقت.
        </p>
        <div class="divide-y divide-line mt-3">
            @forelse($offerings as $offering)
                @php
                    $course = $offering->course;
                    $term = $offering->term;
                    $enabled = $course->is_active && $course->grade->is_active && $course->grade->stage->is_active && $term->is_active && $term->academicYear->is_active;
                    $current = today()->toDateString() >= $term->starts_on && today()->toDateString() <= $term->ends_on;
                @endphp
                <article class="flex gap-3 justify-between items-center flex-wrap py-5">
                    <div class="grow min-w-0">
                        <h3 class="font-medium break-words">{{ $course->name }} · {{ $course->grade->stage->name }} · {{ $course->grade->name }}</h3>
                        <p class="text-sm text-ink-secondary">{{ $term->academicYear->name }} · {{ $term->name }} · <bdi dir="ltr">{{ $term->starts_on }} — {{ $term->ends_on }}</bdi></p>
                    </div>
                    @if(!$enabled || !$current)
                        <x-ui.badge variant="warning">{{ !$enabled?'غير نشط':'خارج فترة الفصل' }}</x-ui.badge>
                    @elseif($offering->granted)
                        <x-ui.badge variant="success">مفعّل</x-ui.badge>
                    @endif
                    <form method="post" action="{{ route('users.access',[$user,$offering]) }}">
                        @csrf
                        @if($offering->granted) @method('DELETE') @endif
                        <x-ui.button type="submit" :variant="$offering->granted?'neutral':'cobalt'">{{ $offering->granted?'إلغاء التفعيل':'تفعيل المقرر' }}</x-ui.button>
                    </form>
                </article>
            @empty
                <p class="py-8">اربط المقرر بفصل دراسي من <a href="{{ route('academics.index','courses') }}" class="text-brand-cobalt">الهيكل الدراسي</a> أولًا.</p>
            @endforelse
        </div>
        <x-pages :items="$offerings"/>
    </section>
</x-platform>
