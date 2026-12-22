<x-platform title="فتح تذكرة">
    <div class="max-w-3xl mx-auto">
        <a class="ds-focus inline-flex gap-2 items-center text-brand-saudi text-sm mb-4" href="{{ route($base.'index') }}">الدعم الفني <x-icon name="arrow"/></a>
        <form action="{{ route($base.'store') }}" method="post" enctype="multipart/form-data" class="rounded-card border border-line bg-canvas p-5 sm:p-6 space-y-4">
            @csrf
            <div class="pb-3 border-b border-line">
                <h2 class="ds-section-title">تذكرة جديدة</h2>
                <p class="text-sm text-ink-secondary mt-1">اكتب عنوانًا مختصرًا وأضف التفاصيل التي تساعد على حل الطلب.</p>
            </div>
            @can('admin')
                <x-ui.input type="email" name="email" label="بريد المعلم" dir="ltr" required maxlength="255" :value="old('email',$email)" autocomplete="off" placeholder="teacher@example.com" hint="أدخل البريد الإلكتروني المسجّل لحساب المعلم صاحب التذكرة."/>
            @endcan
            <x-ui.input name="subject" label="عنوان التذكرة" required maxlength="150" :value="old('subject')" placeholder="مثال: تعذّر تحميل ملف عرض الدرس الأول" hint="لخّص المشكلة أو الطلب في جملة قصيرة وواضحة."/>
            <div class="grid sm:grid-cols-2 gap-4">
                @foreach(['category'=>['القسم',App\Services\SupportTickets::CATEGORIES],'priority'=>['الأولوية',App\Services\SupportTickets::PRIORITIES]] as $field=>[$label,$options])
                    <label class="text-xs font-medium text-ink-secondary">{{ $label }}
                        <select name="{{ $field }}" required class="block mt-1 w-full ds-focus text-ink font-normal text-sm h-9 bg-canvas rounded-control border border-line px-3">
                            @foreach($options as $key=>$value)<option value="{{ $key }}" @selected(old($field)===$key)>{{ $value }}</option>@endforeach
                        </select>
                    </label>
                @endforeach
            </div>
            @include('support.message-form',['opening'=>true])
        </form>
    </div>
</x-platform>
