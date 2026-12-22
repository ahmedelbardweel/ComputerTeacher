<section class="bg-canvas border border-line rounded-card p-4 sm:p-5 min-w-0">
    <h2 class="ds-section-title flex items-center gap-2 pb-3 border-b border-line">
        <span class="text-brand-saudi"><x-icon :name="$icon"/></span>{{ $title }}
    </h2>
    <ol class="divide-y divide-line">
        @forelse($files as $file)
            <li class="flex gap-3 items-start py-3 break-inside-avoid">
                <span class="size-7 grid place-items-center rounded-control text-xs text-brand-saudi bg-brand-saudi-soft font-semibold shrink-0">{{ $loop->iteration }}</span>
                <div class="min-w-0 flex-1">
                    <div class="flex gap-2 justify-between text-sm">
                        @if($file->course_id)
                            <a href="{{ route('library.index',[$file->course_id,'files','q'=>$file->name]) }}" class="ds-focus font-medium break-words min-w-0 hover:text-brand-saudi hover:underline">{{ $file->name }}</a>
                        @else
                            <span class="text-ink-secondary">ملف محذوف #{{ $file->course_file_id }}</span>
                        @endif
                        <strong class="text-brand-saudi tabular-nums">{{ number_format($file->hits) }}</strong>
                    </div>
                    @if($file->course)<p class="text-xs text-ink-secondary break-words mt-0.5">{{ $file->course }}</p>@endif
                    <div class="h-1.5 mt-2 rounded-control bg-surface-subtle overflow-hidden">
                        <div class="h-full bg-brand-saudi-accent rounded-control" style="width:{{ $file->hits*100/$files->first()->hits }}%"></div>
                    </div>
                </div>
            </li>
        @empty
            <li class="text-center text-sm text-ink-secondary py-8">لا يوجد نشاط مسجّل خلال هذه الفترة.</li>
        @endforelse
    </ol>
</section>
