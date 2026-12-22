<x-platform title="آخر مشاهدة">
    <section class="rounded-card border border-line bg-canvas p-4 sm:p-5">
        <div class="mb-2 flex flex-wrap items-center justify-between gap-3 border-b border-line pb-4">
            <h2 class="ds-section-title">المقررات والدروس والملفات التي فتحتها مؤخرًا</h2>
            @if($items->total())
                <form method="post" action="{{ route('teacher.history.clear') }}" onsubmit="return confirm('مسح سجل المشاهدة بالكامل؟')">
                    @csrf @method('DELETE')
                    <x-ui.button variant="outline" size="sm" type="submit" class="text-danger">مسح السجل</x-ui.button>
                </form>
            @endif
        </div>
        <div class="divide-y divide-line">
            @forelse($items as $entry)
                @include('teacher.recent-item')
            @empty
                <div class="py-12 text-center">
                    <p class="text-ink-secondary mb-4">افتح مقررًا أو درسًا لتعود إليه من هنا.</p>
                    <x-ui.button :href="route('teacher.courses')">تصفّح المقررات</x-ui.button>
                </div>
            @endforelse
        </div>
        <x-pages :items="$items"/>
    </section>
</x-platform>
