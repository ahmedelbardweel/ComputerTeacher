<x-platform title="تفاصيل التذكرة">
    <div class="max-w-4xl mx-auto space-y-4">
        <div class="flex justify-between items-center gap-3 flex-wrap">
            <a href="{{ route($base.'index') }}" class="ds-focus text-brand-saudi inline-flex gap-2 items-center text-sm">كل التذاكر <x-icon name="arrow"/></a>
            <form action="{{ route($base.'status',[$ticket->id,$ticket->status==='closed'?'reopen':'close']) }}" method="post" @if($ticket->status!=='closed') onsubmit="return confirm('هل تريد إغلاق التذكرة؟ يمكنك إعادة فتحها لاحقًا.')" @endif>
                @csrf @method('PUT')
                <x-ui.button type="submit" variant="outline" size="sm">{{ $ticket->status==='closed'?'إعادة فتح التذكرة':'إغلاق التذكرة' }}</x-ui.button>
            </form>
        </div>
        <section class="rounded-card border border-line bg-canvas p-4 sm:p-5">
            <div class="flex items-center gap-2 flex-wrap text-xs text-ink-secondary">
                <bdi>#{{ $ticket->id }}</bdi>
                <x-ui.badge :variant="$ticket->status==='closed'?'neutral':'mint'">{{ App\Services\SupportTickets::STATUSES[$ticket->status] }}</x-ui.badge>
                <x-ui.badge :variant="$ticket->priority==='urgent'?'danger':'neutral'">{{ App\Services\SupportTickets::PRIORITIES[$ticket->priority] }}</x-ui.badge>
                <span>{{ App\Services\SupportTickets::CATEGORIES[$ticket->category] }}</span>
                <bdi class="ms-auto">{{ substr($ticket->created_at,0,16) }}</bdi>
            </div>
            <h2 class="font-semibold text-xl break-words mt-3">{{ $ticket->subject }}</h2>
            @can('admin')
                <p class="text-sm text-ink-secondary mt-2 break-all">{{ $teacher->name }} · <bdi>{{ $teacher->email }}</bdi></p>
            @endcan
        </section>
        <section aria-label="المحادثة" class="space-y-3">
            @foreach($messages->getCollection()->reverse() as $message)
                @if($message->kind==='closed'||$message->kind==='reopened')
                    <p id="message-{{ $message->id }}" class="scroll-mt-20 target:text-brand-saudi text-center text-xs text-ink-secondary py-2">{{ App\Services\SupportTickets::EVENTS[$message->kind] }} · {{ $message->from_staff?'الدعم الفني':$message->author }} · <bdi>{{ substr($message->created_at,0,16) }}</bdi></p>
                @else
                    @php($mine = $message->author_id===auth()->id())
                    <article id="message-{{ $message->id }}" @class(['scroll-mt-20 target:border-brand-saudi rounded-card border p-4 sm:p-5 max-w-[95%] sm:max-w-[86%]','me-auto bg-brand-saudi-soft border-brand-saudi-border'=>$mine,'ms-auto bg-canvas border-line'=>!$mine])>
                        <div class="flex flex-wrap items-center gap-2 mb-2">
                            <strong class="text-sm break-words">{{ $mine?'أنت':$message->author }}</strong>
                            @if($message->from_staff)<x-ui.badge variant="mint">الدعم الفني</x-ui.badge>@endif
                            <bdi class="text-xs text-ink-secondary ms-auto">{{ substr($message->created_at,0,16) }}</bdi>
                        </div>
                        <p dir="auto" class="whitespace-pre-wrap break-words leading-7 text-sm">{{ $message->body }}</p>
                        @foreach($attachments->get($message->id,[]) as $attachment)
                            <a class="ds-focus mt-3 flex items-center flex-wrap gap-2 rounded-control border border-line bg-canvas hover:border-brand-saudi-border px-3 py-2" data-turbo="false" href="{{ route($base.'download',[$ticket->id,$attachment->id]) }}">
                                <span class="text-brand-saudi"><x-icon name="attachment"/></span>
                                <bdi class="text-sm break-all flex-1 min-w-0">{{ $attachment->name }}</bdi>
                                <bdi class="text-xs text-ink-secondary">{{ Illuminate\Support\Number::fileSize($attachment->size,1) }}</bdi>
                                <span class="text-brand-saudi"><x-icon name="download"/><span class="sr-only">تحميل</span></span>
                            </a>
                        @endforeach
                    </article>
                @endif
            @endforeach
            <x-pages :items="$messages"/>
        </section>
        @if($ticket->status==='closed')
            <p class="rounded-card border border-line bg-canvas px-4 py-5 text-center text-sm text-ink-secondary">التذكرة مغلقة. يمكنك إعادة فتحها لمتابعة المحادثة.</p>
        @elseif($messages->currentPage()===1)
            <form method="post" action="{{ route($base.'reply',$ticket->id) }}" enctype="multipart/form-data" class="rounded-card bg-canvas border border-line p-4 sm:p-5 space-y-4">
                @csrf
                @include('support.message-form',['opening'=>false])
            </form>
        @else
            <x-ui.button :href="route($base.'show',$ticket->id)">العودة إلى آخر رد</x-ui.button>
        @endif
    </div>
</x-platform>
