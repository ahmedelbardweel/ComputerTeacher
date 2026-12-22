<x-platform :title="$teacher ? 'باقات الاشتراك' : 'الباقات والأسعار'">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <p class="text-ink-secondary text-sm leading-7">
            {{ $teacher ? 'دفعة واحدة دون تجديد تلقائي. يبدأ الوصول بعد تأكيد الدفع وينتهي في التاريخ الموضح.' : 'تظهر الباقة المنشورة للمعلمين عند إتاحة جميع مقرراتها في الفصل الحالي.' }}
        </p>
        @can('manage-billing')
            <x-ui.button :href="route('plans.create')">إضافة باقة</x-ui.button>
        @else
            <x-ui.button variant="outline" :href="route($teacher ? 'teacher.billing' : 'billing.index')">{{ $teacher ? 'فواتيري' : 'الاشتراكات والفواتير' }}</x-ui.button>
        @endcan
    </div>
    @include('billing.notice')
    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @forelse($plans as $plan)
            @php($owned = $teacher && $plan->offerings->every(fn($item)=>$access->get($item->course_id)?->contains($item->term_id)))
            <section class="rounded-card p-6 bg-white border border-line flex flex-col gap-4 min-w-0">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="ds-section-title break-words">{{ $plan->name }}</h2>
                    @if(!$teacher)
                        <x-ui.badge :variant="$plan->available()?'success':'neutral'">{{ $plan->available()?'متاحة':($plan->is_active?'خارج فترة الإتاحة':'غير منشورة') }}</x-ui.badge>
                    @endif
                </div>
                @if($plan->description)<p class="text-sm text-ink-secondary leading-6 break-words">{{ $plan->description }}</p>@endif
                <div>
                    <strong class="text-3xl text-brand-cobalt" dir="ltr">{{ $plan->price() }}</strong> ر.س
                    <p class="text-sm text-ink-secondary mt-2">
                        {{ $plan->days }} يومًا كحد أقصى
                        @if($plan->available()) · حتى <bdi>{{ $plan->validUntil() }}</bdi>@endif
                    </p>
                </div>
                <span class="text-sm text-ink-secondary">عدد الأجهزة المسموح بها لكل اشتراك {{ $plan->device_limit }}</span>
                <ul class="space-y-3 border-t border-line pt-4 mb-2 text-sm leading-6">
                    @foreach($plan->offerings as $item)
                        <li class="flex gap-2"><span class="text-brand-cobalt shrink-0"><x-icon name="check"/></span>{{ $item->label() }}</li>
                    @endforeach
                </ul>
                @if($teacher && $owned)
                    <x-ui.button variant="neutral" class="mt-auto" :href="route('teacher.courses')">مقرراتك مفعّلة</x-ui.button>
                @elseif($teacher)
                    <form method="post" action="{{ route('teacher.order',$plan) }}" class="mt-auto">
                        @csrf
                        <input type="hidden" name="revision" value="{{ $plan->revision }}">
                        <x-ui.button variant="cobalt" type="submit" full>مراجعة الطلب</x-ui.button>
                    </form>
                @endif
                @can('manage-billing')
                    <x-ui.button class="mt-auto" variant="outline" :href="route('plans.edit',$plan)">تعديل الباقة</x-ui.button>
                @endcan
            </section>
        @empty
            <div class="col-span-full rounded-card bg-white text-center py-14 p-5">
                <h2 class="ds-section-title mb-2">لا توجد باقات حاليًا</h2>
                <p class="text-ink-secondary text-sm">{{ $teacher?'يمكنك الاستمرار في تصفّح الملفات المجانية والمقررات المفعّلة.':'أنشئ باقة واربطها بالمقررات والفصول الدراسية لعرضها هنا.' }}</p>
            </div>
        @endforelse
    </div>
</x-platform>
