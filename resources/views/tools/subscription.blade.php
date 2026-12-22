<x-platform title="تخصيص خدمات الاشتراك">
    <div class="max-w-4xl mx-auto space-y-4">
        <a href="{{ route('billing.show',$invoice) }}" class="text-sm text-brand-saudi hover:underline">العودة إلى تفاصيل الفاتورة</a>
        <section class="p-5 bg-canvas rounded-card border border-line">
            <div class="flex items-center flex-wrap gap-2">
                <h2 class="ds-section-title">{{ $invoice->buyer }} · {{ $invoice->plan_name }}</h2>
                <x-ui.badge variant="mint">{{ $subscription->state() }}</x-ui.badge>
            </div>
            <p class="mt-2 text-xs text-ink-secondary"><bdi>{{ $invoice->number }}</bdi> · من {{ $subscription->starts_on }} حتى {{ $subscription->ends_on }}</p>
            <p class="mt-3 text-sm leading-7">تسري الاستثناءات خلال فترة نشاط هذا الاشتراك فقط. المنع هنا لا يلغي ما يمنحه اشتراك آخر. الإيقاف العام والإتاحة لجميع المعلمين يسبقان التخصيص.</p>
        </section>
        <form method="post" data-turbo="false" action="{{ route('services.subscription.update',$subscription) }}">
            @csrf @method('PUT')
            <div class="bg-canvas rounded-card px-4 sm:px-6 border border-line divide-y divide-line">
                @foreach($catalog as $code=>[$name,$icon])
                    @php
                        $rule=$rules[$code];
                        $value=$overrides->has($code)?($overrides[$code]?'allow':'deny'):'inherit';
                    @endphp
                    <div class="flex flex-wrap items-center gap-3 py-4">
                        <span class="text-brand-saudi"><x-icon :name="$icon"/></span>
                        <label for="access-{{ $code }}" class="flex-1 basis-44 text-sm font-medium">{{ $name }}
                            <span class="block text-xs text-ink-secondary mt-1">{{ !$rule->enabled?'متوقفة للجميع':($rule->audience==='everyone'?'متاحة للجميع':(isset($included[$code])?'مشمولة في الباقة':'غير مشمولة في الباقة')) }}</span>
                        </label>
                        @if($rule->enabled && $rule->audience!=='everyone' || $value!=='inherit')
                            <select id="access-{{ $code }}" name="services[{{ $code }}]" class="ds-focus w-full sm:w-48 border border-line bg-canvas px-3 h-10 rounded-control text-sm">
                                @foreach(['inherit'=>'حسب الإعداد العام','allow'=>'سماح خاص','deny'=>'منع لهذا الاشتراك'] as $option=>$label)
                                    <option value="{{ $option }}" @selected(old('services.'.$code,$value)===$option)>{{ $label }}</option>
                                @endforeach
                            </select>
                        @else
                            <a class="text-xs text-brand-saudi hover:underline" href="{{ route('services.index') }}#service-{{ $code }}">الإعداد العام</a>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="mt-4 flex flex-wrap gap-2 items-center">
                @if($overrides->isNotEmpty() || $rules->where('enabled',true)->where('audience','!=','everyone')->isNotEmpty())
                    <x-ui.button type="submit">حفظ تخصيص الاشتراك</x-ui.button>
                @else
                    <p class="text-sm text-ink-secondary">لتخصيص خدمة، حدّد أولًا إتاحتها للمشتركين أو لباقات أو اشتراكات محددة.</p>
                @endif
                <x-ui.button variant="outline" :href="route('services.index')">إدارة خدمات المعلم</x-ui.button>
            </div>
        </form>
    </div>
</x-platform>
