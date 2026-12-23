@php
    $totalPlans = $plans->count();
    $availableCount = $plans->filter(fn ($p) => $p->available())->count();
    $outOfWindowCount = $plans->filter(fn ($p) => $p->is_active && ! $p->available())->count();
    $draftCount = $plans->filter(fn ($p) => ! $p->is_active)->count();
    $avgPrice = $totalPlans ? number_format(($plans->avg('amount') ?? 0) / 100, 2, '.', '') : '0.00';
@endphp

<x-platform :title="$teacher ? 'باقات الاشتراك' : 'الباقات والأسعار'">
    {{-- Header Action Bar --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <p class="text-ink-secondary text-xs sm:text-sm leading-6">
            {{ $teacher ? 'دفعة واحدة دون تجديد تلقائي. يبدأ الوصول بعد تأكيد الدفع وينتهي في التاريخ الموضح.' : 'أدِر باقات الاشتراك للمعلمين، حدّد الأسعار وعدد الأجهزة والمقررات المشمولة لكل باقة.' }}
        </p>
        <div class="flex flex-wrap items-center gap-2">
            @can('manage-services')<x-ui.button variant="outline" size="sm" :href="route('services.index')">إدارة خدمات المعلم</x-ui.button>@endcan
            @can('manage-billing')<x-ui.button variant="outline" size="sm" :href="route('marketing.index')">العروض والكوبونات</x-ui.button>@endcan
            @unless($teacher)
                <x-ui.button variant="outline" size="sm" :href="route('billing.index')">الاشتراكات والفواتير</x-ui.button>
            @else
                <x-ui.button variant="outline" size="sm" :href="route('teacher.billing')">فواتيري</x-ui.button>
            @endunless
            @can('manage-billing')
                <x-ui.button variant="saudi" size="sm" :href="route('plans.create')"><x-icon name="add"/> إضافة باقة جديدة</x-ui.button>
            @endcan
        </div>
    </div>

    @include('billing.notice')

    {{-- Admin & Owner KPI Strip + Filter Bar --}}
    @unless($teacher)
        <section class="grid grid-cols-2 xl:grid-cols-4 gap-3 mb-4">
            <article class="rounded-card border border-line bg-canvas p-3.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs text-ink-muted">إجمالي الباقات</span>
                    <span class="grid size-7 place-items-center rounded-[5px] border border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi"><x-icon name="plans.index"/></span>
                </div>
                <strong class="mt-1.5 block text-2xl font-bold text-ink tabular-nums">{{ $totalPlans }}</strong>
            </article>
            <article class="rounded-card border border-line bg-canvas p-3.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs text-ink-muted">متاحة للمعلمين الآن</span>
                    <span class="grid size-7 place-items-center rounded-[5px] border border-brand-saudi-border bg-success-soft text-brand-saudi"><x-icon name="check"/></span>
                </div>
                <strong class="mt-1.5 block text-2xl font-bold text-brand-saudi tabular-nums">{{ $availableCount }}</strong>
            </article>
            <article class="rounded-card border border-line bg-canvas p-3.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs text-ink-muted">غير منشورة / خارج الإتاحة</span>
                    <span class="grid size-7 place-items-center rounded-[5px] border border-amber-200 bg-warning-soft text-warning"><x-icon name="pause"/></span>
                </div>
                <strong class="mt-1.5 block text-2xl font-bold text-ink tabular-nums">{{ $draftCount + $outOfWindowCount }}</strong>
            </article>
            <article class="rounded-card border border-line bg-canvas p-3.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs text-ink-muted">متوسط سعر الباقة</span>
                    <span class="grid size-7 place-items-center rounded-[5px] border border-line bg-surface text-ink-secondary"><x-icon name="billing.index"/></span>
                </div>
                <strong class="mt-1.5 block text-xl font-bold text-ink tabular-nums" dir="ltr">{{ $avgPrice }} <span class="text-xs font-medium text-ink-muted">ر.س</span></strong>
            </article>
        </section>

        @if($totalPlans > 0)
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2.5 rounded-card border border-line bg-canvas p-3">
                <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="تصفية الباقات">
                    <button type="button" data-plan-filter="all" aria-pressed="true" class="ds-focus rounded-control border border-brand-saudi bg-brand-saudi px-3 py-1 text-xs font-medium text-white cursor-pointer transition">الكل ({{ $totalPlans }})</button>
                    <button type="button" data-plan-filter="available" aria-pressed="false" class="ds-focus rounded-control border border-line bg-surface px-3 py-1 text-xs font-medium text-ink-secondary hover:border-line-strong hover:text-brand-saudi cursor-pointer transition">متاحة ({{ $availableCount }})</button>
                    <button type="button" data-plan-filter="out" aria-pressed="false" class="ds-focus rounded-control border border-line bg-surface px-3 py-1 text-xs font-medium text-ink-secondary hover:border-line-strong hover:text-brand-saudi cursor-pointer transition">خارج الإتاحة ({{ $outOfWindowCount }})</button>
                    <button type="button" data-plan-filter="draft" aria-pressed="false" class="ds-focus rounded-control border border-line bg-surface px-3 py-1 text-xs font-medium text-ink-secondary hover:border-line-strong hover:text-brand-saudi cursor-pointer transition">غير منشورة ({{ $draftCount }})</button>
                </div>
                <input type="search" data-plan-search placeholder="ابحث باسم الباقة أو المقرر..." aria-label="ابحث في الباقات" class="ds-focus h-8 w-full sm:w-64 rounded-control border border-line bg-surface px-3 text-xs text-ink placeholder:text-ink-muted focus:border-brand-saudi focus:bg-canvas">
            </div>
        @endif
    @endunless

    {{-- Executive Pricing Card Grid --}}
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse($plans as $plan)
            @php
                $isAvailable = $plan->available();
                $planState = $isAvailable ? 'available' : ($plan->is_active ? 'out' : 'draft');
                $owned = $teacher && !array_diff_key($benefits[$plan->id],$availableServices) && $plan->offerings->every(fn ($item) => $access->get($item->course_id)?->contains($item->term_id));
                $topBarClass = match ($planState) {
                    'available' => 'bg-brand-saudi',
                    'out'       => 'bg-warning',
                    default     => 'bg-line-strong',
                };
                $searchText = mb_strtolower($plan->name . ' ' . $plan->description . ' ' . $plan->offerings->map->label()->implode(' '));
            @endphp

            <section
                data-plan-card
                data-state="{{ $planState }}"
                data-search="{{ $searchText }}"
                class="flex flex-col overflow-hidden rounded-card border border-line bg-canvas transition-all hover:border-line-strong min-w-0"
            >
                <div class="flex flex-1 flex-col gap-3.5 p-4 sm:p-5">
                    {{-- Plan Header --}}
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-ink break-words">{{ $plan->name }}</h2>
                            @unless($teacher)
                                <span class="mt-0.5 inline-block text-[11px] text-ink-muted">الإصدار #{{ $plan->revision }} · {{ $plan->offerings->count() }} مقرر</span>
                            @endunless
                        </div>
                        @unless($teacher)
                            <x-ui.badge :variant="$isAvailable ? 'saudi' : 'warning'" class="shrink-0">
                                {{ $isAvailable ? 'متاحة' : ($plan->is_active ? 'خارج فترة الإتاحة' : 'غير منشورة') }}
                            </x-ui.badge>
                        @else
                            @if($subscribedPlans->contains($plan->id) || $owned)
                                <x-ui.badge variant="saudi" class="shrink-0">مفعّلة</x-ui.badge>
                            @else
                                <x-ui.badge variant="mint" class="shrink-0">متاحة</x-ui.badge>
                            @endif
                        @endunless
                    </div>

                    @if($plan->description)
                        <p class="text-xs text-ink-secondary leading-6 break-words">{{ $plan->description }}</p>
                    @endif

                    {{-- Highlighted Price Box --}}
                    <div class="rounded-control border border-line bg-surface p-3.5">
                        <div class="flex items-baseline justify-between gap-2">
                            <div>
                                <strong class="text-2xl font-bold text-brand-saudi tabular-nums" dir="ltr">{{ $teacher ? number_format($quotes[$plan->id]['total'] / 100, 2) : $plan->price() }}</strong>
                                <span class="text-xs font-semibold text-ink-secondary">ر.س</span>
                            </div>
                            <x-ui.badge variant="mint">دفعة واحدة</x-ui.badge>
                        </div>

                        @if($teacher && $quotes[$plan->id]['discount'])
                            <p class="text-brand-saudi text-xs mt-2">{{ $quotes[$plan->id]['offer'] }} · خصم {{ number_format($quotes[$plan->id]['discount'] / 100, 2) }} ر.س</p>
                        @endif
                        @if($plan->trial_days)
                            <p class="mt-1 text-xs text-ink-secondary">تجربة مجانية حتى {{ $plan->trial_days }} يومًا لمرة واحدة</p>
                        @endif
                        <div class="mt-2.5 grid grid-cols-2 gap-2 border-t border-line pt-2.5 text-xs">
                            <div class="flex items-center gap-1.5 text-ink-secondary">
                                <span class="text-brand-saudi shrink-0"><x-icon name="activity"/></span>
                                <span>{{ $plan->days }} يومًا كحد أقصى</span>
                            </div>
                            <div class="flex items-center gap-1.5 text-ink-secondary">
                                <span class="text-brand-saudi shrink-0"><x-icon name="security.index"/></span>
                                <span>{{ $plan->device_limit }} أجهزة مسموحة</span>
                            </div>
                        </div>

                        @if($isAvailable)
                            <p class="mt-2 text-[11px] text-ink-muted">
                                متاحة للوصول حتى: <strong class="text-ink"><bdi>{{ $plan->validUntil() }}</bdi></strong>
                            </p>
                        @endif
                    </div>

                    @if($benefits[$plan->id])
                        <div class="text-xs">
                            <p class="font-semibold text-ink-secondary mb-2">خدمات المعلم المشمولة</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($benefits[$plan->id] as $benefit)
                                    <x-ui.badge variant="mint">{{ $benefit }}</x-ui.badge>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    {{-- Included Offerings List --}}
                    <div class="flex-1">
                        <p class="mb-2 text-xs font-semibold text-ink-secondary">المقررات المشمولة ({{ $plan->offerings->count() }})</p>
                        <ul class="space-y-2 text-xs leading-5 max-h-44 overflow-y-auto no-scrollbar">
                            @foreach($plan->offerings as $item)
                                <li class="flex items-start gap-2 rounded-[5px] border border-line/70 bg-surface/60 px-2.5 py-1.5">
                                    <span class="text-brand-saudi shrink-0 mt-0.5 [&_svg]:size-3.5"><x-icon name="check"/></span>
                                    <span class="min-w-0 flex-1 break-words text-ink">{{ $item->label() }}</span>
                                    @if(! $teacher && ! $item->available())
                                        <x-ui.badge variant="neutral" class="shrink-0">غير متاح</x-ui.badge>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    {{-- Card Footer Actions --}}
                    <div class="mt-auto border-t border-line pt-3.5">
                        @if($teacher && $subscribedPlans->contains($plan->id))
                            <x-ui.button variant="outline" full :href="route('teacher.billing')">تفاصيل اشتراكي والتجديد</x-ui.button>
                        @elseif($teacher && $owned)
                            <x-ui.button variant="neutral" full :href="route('teacher.courses')">مقرراتك مفعّلة</x-ui.button>
                            <x-ui.button class="mt-2" variant="outline" full :href="route('teacher.billing')">اشتراكاتي والتجديد</x-ui.button>
                        @elseif($teacher)
                            <form method="post" action="{{ route('teacher.order',$plan) }}">
                                @csrf
                                <input type="hidden" name="revision" value="{{ $plan->revision }}">
                                <div class="mb-2"><x-ui.input name="coupon" maxlength="40" placeholder="كود الخصم (اختياري)" aria-label="كود الخصم" hint="يُطبق الخصم الأكبر دون جمع العروض."/></div>
                                <x-ui.button variant="saudi" type="submit" full>اشترك الآن <x-icon name="arrow"/></x-ui.button>
                            </form>
                            @if($plan->trial_days && !$usedTrials->contains($plan->id))
                                <form class="mt-2" method="post" action="{{ route('teacher.order',$plan) }}">
                                    @csrf
                                    <input type="hidden" name="revision" value="{{ $plan->revision }}">
                                    <input type="hidden" name="kind" value="trial">
                                    <x-ui.button type="submit" variant="outline" full>ابدأ التجربة المجانية</x-ui.button>
                                </form>
                            @endif
                        @else
                            <div class="flex items-center gap-2">
                                @can('manage-billing')
                                    <x-ui.button variant="saudi" size="sm" class="flex-1" :href="route('plans.edit',$plan)"><x-icon name="edit"/> تعديل الباقة</x-ui.button>
                                @endcan
                                <x-ui.button variant="outline" size="sm" :href="route('billing.index',['q'=>$plan->name])">الفواتير</x-ui.button>
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        @empty
            <div class="col-span-full rounded-card border border-line bg-canvas text-center py-12 p-5">
                <span class="mx-auto mb-3 grid size-12 place-items-center rounded-card border border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi"><x-icon name="plans.index"/></span>
                <h2 class="ds-section-title mb-1.5">لا توجد باقات حاليًا</h2>
                <p class="text-ink-secondary text-xs">{{ $teacher ? 'يمكنك الاستمرار في تصفّح الملفات المجانية والمقررات المفعّلة.' : 'أنشئ أول باقة واربطها بالمقررات والفصول الدراسية لعرضها للمعلمين.' }}</p>
                @can('manage-billing')
                    <div class="mt-4">
                        <x-ui.button variant="saudi" :href="route('plans.create')"><x-icon name="add"/> إضافة أول باقة</x-ui.button>
                    </div>
                @endcan
            </div>
        @endforelse
    </div>
</x-platform>
