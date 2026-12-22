<x-platform title="لوحة المعلم">
    <section class="flex items-center justify-between gap-4 bg-brand-saudi text-white border border-brand-saudi-deep/30 rounded-card px-5 py-5 sm:px-6 mb-4">
        <div class="min-w-0">
            <h2 class="text-2xl font-bold leading-snug break-words">أهلًا، {{ Str::before(auth()->user()->name,' ') }}</h2>
            <p class="mt-1 mb-4 text-sm text-white/85">اختر مقررك للوصول إلى الوحدات والدروس والملفات.</p>
            <div class="flex flex-wrap gap-2">
                <x-ui.button :href="route('teacher.courses')" variant="white">تصفّح المقررات <x-icon name="arrow"/></x-ui.button>
                <x-ui.button :href="route('tools.home')" variant="deep"><x-icon name="toolbox"/> خدمات المعلم</x-ui.button>
                <x-ui.button :href="route('teacher.plans')" variant="deep">باقات الاشتراك</x-ui.button>
            </div>
        </div>
        <div class="hidden sm:flex gap-2.5 shrink-0">
            @foreach([['courses','المقررات',$courseCount],['files','الملفات',$fileCount]] as [$icon,$label,$count])
                <div class="flex flex-col items-start gap-1 bg-white/10 border border-white/15 rounded-card p-3.5 min-w-24">
                    <x-icon :name="$icon"/>
                    <b class="text-xl font-bold mt-1">{{ $count }}</b>
                    <span class="text-white/85 text-xs">{{ $label }}</span>
                </div>
            @endforeach
        </div>
    </section>

    @include('teacher.search-box')

    @if($lastViewed)
        <section class="rounded-card bg-canvas border border-line px-4 pt-4 mb-4">
            <div class="flex items-center justify-between flex-wrap gap-2">
                <h2 class="ds-section-title">تابع من حيث توقفت</h2>
                <a class="ds-focus text-sm text-brand-saudi hover:underline" href="{{ route('teacher.history') }}">سجل المشاهدة</a>
            </div>
            @include('teacher.recent-item',['entry'=>$lastViewed])
        </section>
    @endif

    @if($pendingInvoice)
        <div class="bg-canvas rounded-card border border-line mb-4 px-4 py-3 flex items-center justify-between gap-3 flex-wrap">
            <p class="text-sm">لديك طلب بانتظار الدفع لباقة <strong class="text-brand-saudi">{{ $pendingInvoice->plan_name }}</strong></p>
            <a class="ds-focus text-xs font-semibold text-brand-saudi hover:underline" href="{{ route('billing.show',$pendingInvoice) }}">متابعة الطلب</a>
        </div>
    @endif

    <div class="flex flex-wrap justify-between items-center gap-3 mb-3">
        <h2 class="ds-section-title">المقررات الدراسية</h2>
        <a href="{{ route('teacher.courses.order') }}" class="ms-auto ds-focus text-xs font-medium text-brand-saudi flex items-center gap-1.5 hover:underline"><x-icon name="sort"/> تخصيص الترتيب</a>
        <a href="{{ route('teacher.courses') }}" class="ds-focus text-xs font-medium text-brand-saudi flex items-center gap-1.5 hover:underline">عرض الكل <x-icon name="arrow"/></a>
    </div>

    @include('teacher.cards')

    <section class="bg-canvas rounded-card border border-line mt-4 p-4 sm:p-5">
        <h2 class="ds-section-title pb-3 border-b border-line">أحدث الملفات</h2>
        @include('teacher.files',['recent'=>true])
    </section>
</x-platform>
