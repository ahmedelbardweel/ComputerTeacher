<x-platform title="الإشعارات">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <nav aria-label="تصفية الإشعارات" class="flex flex-wrap gap-2">
            @foreach([''=>'الكل','unread'=>'غير المقروءة','files'=>'الملفات','subscriptions'=>'الاشتراكات','notice'=>'الإدارة','support'=>'الدعم الفني'] as $filter=>$label)
                <x-ui.button size="sm" :variant="request('filter','')===$filter?'saudi':'outline'" :href="route('teacher.notifications',array_filter(['filter'=>$filter]))">{{ $label }}</x-ui.button>
            @endforeach
        </nav>
        <form action="{{ route('teacher.notifications.all') }}" method="post">
            @csrf @method('PUT')
            <x-ui.button type="submit" variant="outline" size="sm"><x-icon name="check"/> تحديد الكل كمقروء</x-ui.button>
        </form>
    </div>
    <div class="rounded-card bg-canvas border border-line divide-y divide-line overflow-hidden">
        @forelse($notices as $notice)
            <article @class(['flex flex-wrap items-center gap-3 p-4','bg-brand-saudi-soft/50'=>!$notice->read_at])>
                <span class="text-brand-saudi"><x-icon :name="$notice->ticket_id?'teacher.support.index':($notice->course_id?'files':'billing.index')"/></span>
                <div class="min-w-0 flex-1 basis-48">
                    <div class="flex items-center gap-2 mb-1">
                        <x-ui.badge :variant="in_array($notice->kind,['ending','expired','suspended'])?'warning':'mint'">{{ App\Services\TeacherNotifications::LABELS[$notice->kind] }}</x-ui.badge>
                        @unless($notice->read_at)<span class="text-xs text-brand-saudi">غير مقروء</span>@endunless
                    </div>
                    <h2 class="font-medium text-sm break-words">{{ $notice->title }}</h2>
                    <p class="text-xs text-ink-secondary mt-1">
                        @if($notice->kind==='notice')
                            <span class="block text-sm text-ink whitespace-pre-line break-words leading-7 mb-1">{{ $notice->ticket_event }}</span>
                            <bdi>{{ substr($notice->event_at,0,16) }}</bdi>
                        @elseif($notice->ticket_id)
                            {{ App\Services\SupportTickets::EVENTS[$notice->ticket_event] }} · <bdi>#{{ $notice->ticket_id }}</bdi> · <bdi>{{ substr($notice->event_at,0,16) }}</bdi>
                        @elseif($notice->course_id)
                            {{ $notice->course_name }} · <bdi>{{ substr($notice->event_at,0,16) }}</bdi>
                        @else
                            تاريخ انتهاء الاشتراك <bdi>{{ $notice->ends_on }}</bdi>
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @unless($notice->read_at)
                        <form method="post" action="{{ route('teacher.notifications.read',[$notice->kind,$notice->item_id]) }}">
                            @csrf @method('PUT')
                            <x-ui.button type="submit" variant="ghost" size="sm">تحديد كمقروء</x-ui.button>
                        </form>
                    @endunless
                    @if($notice->ticket_id)
                        <x-ui.button variant="outline" size="sm" :href="route('teacher.support.show',['ticket'=>$notice->ticket_id,'message'=>$notice->item_id]).'#message-'.$notice->item_id">عرض التذكرة</x-ui.button>
                    @elseif($notice->kind!=='notice')
                        <x-ui.button variant="outline" size="sm" :href="$notice->course_id?route('teacher.course',['course'=>$notice->course_id,'file'=>$notice->item_id]).'#file-'.$notice->item_id:route('billing.show',$notice->item_id)">
                            {{ $notice->course_id?'عرض الملف':'تفاصيل الاشتراك' }}
                        </x-ui.button>
                    @endif
                </div>
            </article>
        @empty
            <div class="text-center py-14 px-5">
                <span class="inline-flex rounded-nav p-3 bg-brand-saudi-soft text-brand-saudi"><x-icon name="teacher.notifications"/></span>
                <h2 class="ds-section-title mt-2">{{ request('filter')==='unread'?'قرأت جميع الإشعارات':'لا توجد إشعارات حاليًا' }}</h2>
                <p class="mt-2 text-sm text-ink-secondary">ستجد هنا ردود الدعم الفني والملفات الجديدة وتنبيهات الاشتراك.</p>
            </div>
        @endforelse
    </div>
    <x-pages :items="$notices"/>
</x-platform>
