@php
    $title=App\Services\DocumentCatalog::TYPES[$kind][3];
    $selectedPlans=(array)old('plans',old('audience')?[]:$selected);
@endphp
<x-platform :title="($row?'تعديل قالب ':'إضافة قالب ').$title">
    <div class="mb-4 flex items-center gap-2 flex-wrap justify-between">
        <a class="text-brand-saudi text-sm hover:underline" href="{{ route('templates.index',['kind'=>$kind]) }}">العودة إلى قوالب {{ $title }}</a>
        <p class="text-xs text-ink-secondary">تظل المستندات السابقة بتصميمها المحفوظ.</p>
    </div>
    <div class="grid lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] gap-4 items-start">
        <form method="post" data-template-form data-turbo="false" class="space-y-4 min-w-0" action="{{ $row?route('templates.update',[$kind,$row->id]):route('templates.store',$kind) }}">
            @csrf
            @if($row)
                @method('PUT')
                <input type="hidden" name="revision" value="{{ old('revision',$row->revision) }}">
            @endif
            <section class="bg-canvas rounded-card p-4 sm:p-5 border border-line space-y-4">
                <h2 class="ds-section-title">بيانات القالب</h2>
                <x-ui.input name="name" label="اسم القالب" required maxlength="80" :value="old('name',$row?->name)" placeholder="مثال · إشراقة"/>
                <div class="grid grid-cols-2 gap-3">
                    @foreach(['layout'=>['التصميم',App\Services\DocumentTemplates::LAYOUTS],'font'=>['الخط',App\Services\DocumentTemplates::FONTS]] as $field=>[$label,$options])
                        <label class="text-xs text-ink-secondary">{{ $label }}
                            <select class="block bg-canvas text-sm text-ink border border-line rounded-control h-10 mt-1 w-full ds-focus px-2" name="{{ $field }}">
                                @foreach($options as $key=>$option)<option value="{{ $key }}" @selected(old($field,$design[$field])===$key)>{{ $option }}</option>@endforeach
                            </select>
                        </label>
                    @endforeach
                    @foreach(['accent'=>'اللون الرئيسي','decoration'=>'لون التفاصيل'] as $field=>$label)
                        <label class="text-xs text-ink-secondary">{{ $label }}
                            <input type="color" name="{{ $field }}" required class="mt-1 block w-full h-10 cursor-pointer border border-line rounded-control bg-canvas p-1" value="{{ old($field,$design[$field]) }}">
                        </label>
                    @endforeach
                </div>
                <x-ui.input name="heading" :label="$kind==='certificate'?'عبارة تقديم المُكرّم':'العبارة الافتتاحية'" maxlength="70" :value="old('heading',$design['heading'])" placeholder="اتركها فارغة لاستخدام النص الافتراضي"/>
                <x-ui.input name="footer" label="تذييل المستند" maxlength="90" :value="old('footer',$design['footer'])" placeholder="عبارة ختامية اختيارية"/>
            </section>
            <section class="bg-canvas rounded-card border border-line p-4 sm:p-5 space-y-3">
                <h2 class="ds-section-title">إتاحة القالب</h2>
                <p class="text-xs text-ink-secondary leading-6">يجب أن تتوفر خدمة {{ $title }} للمعلم أولًا.
                    <a class="text-brand-saudi hover:underline" href="{{ route('services.index') }}#service-{{ $kind }}">إعدادات الخدمة</a>
                </p>
                @if(!$rule->enabled)<p class="text-xs text-warning">الخدمة متوقفة حاليًا، ولن يظهر القالب حتى تفعيلها.</p>@endif
                <fieldset class="flex flex-wrap gap-3">
                    <legend class="sr-only">المستفيدون</legend>
                    @foreach(App\Services\DocumentTemplates::AUDIENCES as $key=>$label)
                        <label class="flex items-center gap-1.5 text-sm cursor-pointer">
                            <input type="radio" name="audience" value="{{ $key }}" required class="accent-brand-saudi" @checked(old('audience',$row?->audience??'everyone')===$key)> {{ $label }}
                        </label>
                    @endforeach
                </fieldset>
                <fieldset class="service-plans space-y-2">
                    <legend class="text-xs text-ink-secondary">الباقات المشمولة</legend>
                    @forelse($plans as $plan)
                        <label class="flex items-center gap-2 bg-surface p-2 rounded-control text-sm cursor-pointer">
                            <input type="checkbox" name="plans[]" value="{{ $plan->id }}" class="accent-brand-saudi" @checked(in_array($plan->id,$selectedPlans))>
                            <span class="break-words min-w-0">{{ $plan->name }}</span>
                            @unless($plan->is_active)<small>غير منشورة</small>@endunless
                            @if($rule->audience==='plans' && !in_array($plan->id,$rule->plans))<small class="text-warning">لا تشمل الخدمة</small>@endif
                        </label>
                    @empty
                        <p class="text-xs text-ink-secondary">لا توجد باقات.</p>
                    @endforelse
                </fieldset>
                <input type="hidden" name="enabled" value="0">
                <label class="flex gap-2 pt-3 border-t border-line text-sm items-center cursor-pointer">
                    <input type="checkbox" class="accent-brand-saudi size-4" name="enabled" value="1" @checked(old('enabled',$row?->enabled??true))> تفعيل القالب للمعلمين
                </label>
            </section>
            <div class="flex gap-2 flex-wrap">
                <x-ui.button type="submit">حفظ القالب</x-ui.button>
                <x-ui.button variant="outline" :href="route('templates.index',['kind'=>$kind])">إلغاء</x-ui.button>
            </div>
        </form>
        <section class="border border-line bg-canvas rounded-card p-4 min-w-0 lg:sticky lg:top-16">
            <div class="flex items-center justify-between mb-3">
                <h2 class="ds-section-title">معاينة مباشرة</h2>
                <x-ui.badge variant="neutral">بيانات توضيحية</x-ui.badge>
            </div>
            <div class="overflow-hidden rounded-control bg-surface border border-line">
                <iframe data-template-preview title="معاينة قالب {{ $title }}" srcdoc="{{ $sample }}" class="block w-full h-[64vh] border-0"></iframe>
            </div>
            <p data-contrast-note hidden class="mt-3 text-warning text-xs">اللون الرئيسي فاتح. يُفضّل اختيار لون أغمق لسهولة القراءة.</p>
        </section>
    </div>
</x-platform>
