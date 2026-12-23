<x-platform title="الدعم الفني">
    <div class="flex flex-wrap gap-3 items-center justify-between mb-4">
        <div>
            <h2 class="ds-section-title">{{ $staff?'تذاكر المعلمين':'تذاكري' }}</h2>
            <p class="text-xs text-ink-secondary mt-1">{{ $staff?'تابع طلبات المعلمين وردودهم من مكان واحد.':'افتح تذكرة لطلب المساعدة وتابع ردود فريق الدعم هنا.' }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($staff)<x-ui.button variant="outline" size="sm" :href="route('inbox.index')">رسائل الزوار</x-ui.button>@endif
            @if($unreadCount)
                <form action="{{ route($base.'read-all') }}" method="post">
                    @csrf @method('PUT')
                    <x-ui.button variant="outline" type="submit" size="sm"><x-icon name="check"/> تحديد الكل كمقروء</x-ui.button>
                </form>
            @endif
            <x-ui.button :href="route($base.'create')"><x-icon name="add"/> فتح تذكرة</x-ui.button>
        </div>
    </div>
    <nav class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4" aria-label="حالة التذاكر">
        @foreach([''=>'كل التذاكر']+App\Services\SupportTickets::STATUSES as $key=>$label)
            <a href="{{ route($base.'index',array_filter(['status'=>$key])) }}"
               @class(['ds-focus rounded-card border p-4','bg-brand-saudi-soft border-brand-saudi text-brand-saudi-deep'=>request('status','')===$key && !request()->boolean('unread'),
                'bg-canvas border-line hover:border-line-strong'=>request('status','')!==$key || request()->boolean('unread')])>
                <span class="text-xs font-medium">{{ $label }}</span>
                <strong class="block text-xl mt-1">{{ number_format($key===''?$counts->sum():$counts->get($key,0)) }}</strong>
            </a>
        @endforeach
    </nav>
    <section class="rounded-card bg-canvas border border-line px-4 sm:px-5">
        <form action="{{ route($base.'index') }}" method="get" class="flex flex-wrap gap-3 items-center py-4 border-b border-line">
            @if(request()->filled('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
            <div class="grow basis-52 min-w-0">
                <x-ui.input name="q" type="search" maxlength="150" :value="request('q')" aria-label="البحث في التذاكر" :placeholder="$staff?'رقم التذكرة أو عنوانها أو اسم المعلم أو بريده':'رقم التذكرة أو عنوانها'"/>
            </div>
            @foreach(['category'=>['كل الأقسام',App\Services\SupportTickets::CATEGORIES],'priority'=>['كل الأولويات',App\Services\SupportTickets::PRIORITIES]] as $field=>[$label,$options])
                <select name="{{ $field }}" aria-label="{{ $label }}" class="ds-focus rounded-control border border-line text-sm h-9 px-2 bg-canvas max-w-full">
                    <option value="">{{ $label }}</option>
                    @foreach($options as $key=>$name)<option value="{{ $key }}" @selected(request($field)===$key)>{{ $name }}</option>@endforeach
                </select>
            @endforeach
            <label class="inline-flex gap-2 items-center text-xs cursor-pointer">
                <input type="checkbox" class="size-4 accent-brand-saudi" name="unread" value="1" @checked(request()->boolean('unread'))>
                غير المقروءة ({{ $unreadCount }})
            </label>
            <x-ui.button type="submit">بحث</x-ui.button>
            @if(request()->anyFilled(['q','category','priority','status','unread']))
                <a class="text-xs text-brand-saudi hover:underline" href="{{ route($base.'index') }}">مسح الفلاتر</a>
            @endif
        </form>
        <div class="divide-y divide-line">
            @forelse($tickets as $ticket)
                <a href="{{ route($base.'show',$ticket->id) }}" class="ds-focus flex flex-wrap items-center gap-3 py-4 hover:bg-surface">
                    <span class="grid size-10 place-items-center rounded-control bg-brand-saudi-soft text-brand-saudi shrink-0"><x-icon name="admin.support.index"/></span>
                    <div class="flex-1 min-w-0 basis-52">
                        <div class="flex items-center flex-wrap gap-2 text-xs text-ink-secondary">
                            <bdi>#{{ $ticket->id }}</bdi> · {{ App\Services\SupportTickets::CATEGORIES[$ticket->category] }}
                            @if($staff)<span class="break-all">· {{ $ticket->teacher }}</span>@endif
                            @if($ticket->priority==='urgent')<x-ui.badge variant="danger">عاجلة</x-ui.badge>@endif
                            @if($ticket->unread)<x-ui.badge>غير مقروءة</x-ui.badge>@endif
                        </div>
                        <h3 class="font-semibold mt-1 break-words">{{ $ticket->subject }}</h3>
                        <p class="text-sm text-ink-secondary truncate">{{ $ticket->body??App\Services\SupportTickets::EVENTS[$ticket->kind] }}</p>
                    </div>
                    <div class="flex items-center flex-wrap gap-3 ms-auto">
                        <span class="text-xs text-ink-secondary"><bdi>{{ substr($ticket->updated_at,0,16) }}</bdi></span>
                        <x-ui.badge :variant="$ticket->status==='closed'?'neutral':($ticket->status==='waiting_staff'?'warning':'mint')">{{ App\Services\SupportTickets::STATUSES[$ticket->status] }}</x-ui.badge>
                        <x-icon name="arrow"/>
                    </div>
                </a>
            @empty
                <div class="text-center py-12">
                    <span class="inline-grid size-12 place-items-center rounded-control bg-brand-saudi-soft text-brand-saudi"><x-icon name="teacher.support.index"/></span>
                    <h3 class="ds-section-title mt-3">{{ request()->boolean('unread')?'لا توجد تذاكر غير مقروءة':($counts->sum()?'لا توجد تذاكر مطابقة':'لا توجد تذاكر حتى الآن') }}</h3>
                    @if(request()->anyFilled(['q','category','priority','status','unread']))
                        <a class="inline-block mt-2 text-sm text-brand-saudi hover:underline" href="{{ route($base.'index') }}">عرض كل التذاكر</a>
                    @endif
                </div>
            @endforelse
        </div>
        @if($tickets->hasPages())<div class="pb-4"><x-pages :items="$tickets"/></div>@endif
    </section>
</x-platform>
