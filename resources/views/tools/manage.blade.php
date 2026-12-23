<x-platform title="إدارة خدمات المعلم">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="ds-section-title">إتاحة الخدمات <span class="text-xs font-normal text-ink-secondary ms-2">{{ $rules->where('enabled',true)->count() }} من {{ $rules->count() }} مفعّلة</span></h2>
            <p class="mt-1 text-sm text-ink-secondary">تسري التغييرات فورًا على الاشتراكات الحالية والجديدة. الإيقاف يحفظ الإعدادات وأعمال المعلمين.</p>
        </div>
        <div class="flex gap-2 flex-wrap">
            @can('manage-content')<x-ui.button variant="outline" :href="route('templates.index')">قوالب المستندات</x-ui.button>@endcan
            @can('view-finance')
            <x-ui.button variant="outline" :href="route('plans.index')">الباقات</x-ui.button>
            <x-ui.button :href="route('billing.index')">تخصيص اشتراك <x-icon name="arrow"/></x-ui.button>
            @endcan
        </div>
    </div>
    <section class="border border-line rounded-card bg-canvas divide-y divide-line px-4 sm:px-6">
        @foreach($catalog as $code=>[$name,$icon,$description])
            @php
                $rule=$rules[$code];
                $retry=old('editing')===$code;
                $audience=$retry?old('audience',$rule->audience):$rule->audience;
                $selected=$retry?(array)old('plans',[]):$rule->plans;
            @endphp
            <article class="py-4" id="service-{{ $code }}">
                <div class="flex gap-3 items-center flex-wrap">
                    <span class="grid place-items-center size-10 rounded-control bg-brand-saudi-soft text-brand-saudi shrink-0"><x-icon :name="$icon"/></span>
                    <div class="flex-1 basis-44 min-w-0">
                        <h3 class="text-sm font-semibold">{{ $name }}</h3>
                        <p class="text-xs text-ink-secondary mt-1">{{ $audiences[$rule->audience] }}@if($rule->audience==='plans') · {{ $plans->only($rule->plans)->pluck('name')->join('، ') }}@endif</p>
                    </div>
                    <div class="flex items-center gap-3 ms-auto">
                        <x-ui.badge :variant="$rule->enabled?'success':'neutral'">{{ $rule->enabled?'مفعّلة':'متوقفة' }}</x-ui.badge>
                        <form method="post" data-turbo="false" action="{{ route('services.toggle',$code) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="revision" value="{{ $rule->revision }}">
                            <input type="hidden" name="enabled" value="{{ $rule->enabled?0:1 }}">
                            <x-ui.button type="submit" size="sm" class="w-20" :variant="$rule->enabled?'outline':'saudi'" :aria-label="($rule->enabled?'إيقاف ':'تفعيل ').$name">{{ $rule->enabled?'إيقاف':'تفعيل' }}</x-ui.button>
                        </form>
                    </div>
                </div>
                <details class="mt-2 sm:ms-[3.25rem]" @if($retry) open @endif>
                    <summary class="text-xs font-medium text-brand-saudi cursor-pointer w-fit py-1">تحديد المستفيدين والباقات</summary>
                    <form method="post" data-turbo="false" action="{{ route('services.update',$code) }}" class="bg-surface border border-line mt-2 rounded-control p-4 space-y-4">
                        @csrf @method('PUT')
                        <input type="hidden" name="revision" value="{{ $rule->revision }}">
                        <input type="hidden" name="editing" value="{{ $code }}">
                        <fieldset class="grid sm:grid-cols-2 xl:grid-cols-4 gap-2">
                            <legend class="text-xs text-ink-secondary mb-2">من يستطيع استخدام {{ $name }} عند تفعيل الخدمة؟</legend>
                            @foreach($audiences as $key=>$label)
                                <label class="cursor-pointer flex gap-2 items-center text-sm border border-line rounded-control bg-canvas p-3 has-checked:border-brand-saudi has-checked:bg-brand-saudi-soft">
                                    <input name="audience" class="accent-brand-saudi" value="{{ $key }}" type="radio" required @checked($audience===$key)> {{ $label }}
                                </label>
                            @endforeach
                        </fieldset>
                        <fieldset class="service-plans">
                            <legend class="text-xs text-ink-secondary mb-2">اختر باقة أو أكثر</legend>
                            <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3 max-h-56 overflow-y-auto">
                                @forelse($plans as $plan)
                                    <label class="flex items-center gap-2 cursor-pointer rounded-control text-sm p-2 bg-canvas border border-line break-words">
                                        <input type="checkbox" name="plans[]" value="{{ $plan->id }}" @checked(in_array($plan->id,$selected)) class="accent-brand-saudi shrink-0">
                                        {{ $plan->name }} @unless($plan->is_active)<small>غير منشورة</small>@endunless
                                    </label>
                                @empty
                                    <p class="text-sm text-ink-secondary">لا توجد باقات حتى الآن.</p>
                                @endforelse
                            </div>
                        </fieldset>
                        @if($code==='exam'||$code==='questions')<p class="text-xs text-ink-secondary">يتطلب إنشاء اختبار جديد إتاحة الاختبارات وبنك الأسئلة معًا. يمكن فتح الاختبارات المحفوظة دون البنك.</p>@endif
                        @if($code==='print')<p class="text-xs text-ink-secondary">يتحكم هذا الخيار في أزرار الطباعة والتصدير داخل المنصة. لا يؤثر على الفواتير أو وظيفة الطباعة في المتصفح.</p>@endif
                        <x-ui.button type="submit" size="sm">حفظ الإتاحة</x-ui.button>
                    </form>
                </details>
            </article>
        @endforeach
    </section>
    <p class="mt-4 text-sm text-ink-secondary leading-7">تشمل الاشتراكات النشطة التجارب المجانية. @can('view-finance') لتخصيص اشتراك فردي، افتح فاتورته من <a class="text-brand-saudi underline" href="{{ route('billing.index') }}">سجل الفواتير</a> واختر «تخصيص خدمات الاشتراك». @endcan</p>
</x-platform>
