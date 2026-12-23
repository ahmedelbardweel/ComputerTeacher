@php
    [$title,$icon,$hint,$singular]=App\Services\DocumentCatalog::TYPES[$kind];
    $previous=$doc->data['design']['code']??$doc?->template;
    $style=old('template',$choices->has('saved')?'saved':($previous??$choices->keys()->first()));
@endphp
<x-platform :title="($doc?'تعديل ':'إنشاء ').$singular">
    @if($choices->isEmpty())
        <section class="text-center rounded-card p-8 border border-line bg-canvas">
            <h2 class="ds-section-title">لا يوجد قالب متاح لهذا المستند حاليًا</h2>
            <p class="text-sm text-ink-secondary mt-2 mb-4">يمكنك الرجوع إلى مستنداتك المحفوظة أو الاطلاع على الباقات.</p>
            <x-ui.button variant="outline" :href="route('tools.list',$kind)">مستنداتي</x-ui.button>
            <x-ui.button :href="route('teacher.plans')">الباقات</x-ui.button>
        </section>
    @else
    <form method="post" data-turbo="false" enctype="multipart/form-data" action="{{ $doc?route('tools.update',[$kind,$doc->id]):route('tools.store',$kind) }}" class="max-w-5xl mx-auto space-y-4">
        @csrf
        @if($doc) @method('PUT') @endif
        <a href="{{ route('tools.list',$kind) }}" class="inline-block text-sm text-brand-saudi hover:underline">العودة إلى {{ $title }}</a>
        <section class="p-4 sm:p-5 bg-canvas rounded-card border border-line space-y-4">
            <x-ui.input name="title" required :maxlength="$kind==='certificate'?65:150" :label="$kind==='cv'?'اسم المستند في قائمتي':'عنوان المستند'" :value="old('title',$doc?->title??($kind==='certificate'?$singular:''))" :placeholder="App\Services\DocumentCatalog::titlePlaceholder($kind)" hint="عنوان يسهل عليك تمييز المستند في قائمتك وعند الطباعة."/>
            <fieldset>
                <legend class="text-xs font-medium text-ink-secondary mb-2">قالب الطباعة</legend>
                @if($doc && !$choices->has($previous))
                    <p class="text-xs text-warning mb-3">لم يعد القالب السابق متاحًا. اختر قالبًا آخر للحفظ، أو ارجع لمعاينة النسخة الأصلية.</p>
                @endif
                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2 sm:gap-3 max-h-80 overflow-y-auto">
                    @foreach($choices as $key=>$option)
                        <label class="flex items-center flex-wrap gap-2 p-2 sm:p-3 cursor-pointer border border-line bg-canvas rounded-control has-checked:border-brand-saudi has-checked:bg-brand-saudi-soft text-sm">
                            <input type="radio" name="template" required value="{{ $key }}" @checked($style===$key) class="size-4 accent-brand-saudi">
                            <span class="min-w-0 break-words flex-1">{{ $option['name'] }} @if($key==='saved')<small class="block text-ink-secondary">النسخة المحفوظة</small>@endif</span>
                            @include('tools.template-sample',['sampleDesign'=>$option,'small'=>true])
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div class="grid sm:grid-cols-2 gap-4 border-t pt-4 border-line">
                @foreach($fields as $key=>$field)
                    @php
                        $value=old('fields.'.$key,$values[$key]??'');
                        $required=$field[2]??false;
                        $label=$field[0].($required?' *':'');
                        $placeholder=App\Services\DocumentCatalog::placeholder($key, $kind);
                    @endphp
                    @if($field[1]==='area')
                        <label @class(['text-xs text-ink-secondary font-medium','sm:col-span-2'=>$kind==='certificate'])>
                            {{ $label }}
                            <textarea name="fields[{{ $key }}]" rows="{{ $key==='recipients'?5:3 }}" maxlength="{{ $key==='reason'?260:4000 }}" @required($required) placeholder="{{ $placeholder }}" class="ds-focus mt-1 w-full rounded-control border border-line resize-y p-3 font-normal text-ink text-sm leading-6 placeholder:text-ink-muted">{{ $value }}</textarea>
                        </label>
                    @else
                        <x-ui.input :name="'fields['.$key.']'" :label="$label" :type="$field[1]" :value="$value" :required="$required" :placeholder="$placeholder" :maxlength="$kind==='certificate'?70:160"/>
                    @endif
                @endforeach
            </div>
            <p class="text-xs text-ink-secondary">الحقول المميزة بنجمة مطلوبة. @if($kind==='certificate')يمكن إدخال 50 اسمًا بحد أقصى، وتُطبع كل شهادة في صفحة مستقلة.@endif</p>
        </section>
        @if(in_array($kind,['portfolio','report']))
            <section class="rounded-card p-4 bg-canvas border border-line">
                <h2 class="ds-section-title mb-2">الشواهد والمرفقات</h2>
                @foreach($evidence as $entry)
                    <label class="flex gap-2 items-center text-sm my-2 break-all">
                        <input name="remove[]" type="checkbox" class="accent-brand-saudi" value="{{ $entry->id }}"> إزالة {{ $entry->name }} عند الحفظ
                    </label>
                @endforeach
                <input aria-label="رفع شواهد" class="mt-2 block w-full text-xs file:cursor-pointer file:me-3 file:p-2 file:bg-brand-saudi-soft file:text-brand-saudi file:rounded-control" name="evidence[]" type="file" multiple accept=".jpg,.jpeg,.png,.webp,.pdf">
                <p class="mt-2 text-xs text-ink-secondary">حتى 6 صور أو ملفات PDF، بحد 5 ميجابايت للملف. يظهر فهرس الشواهد في النسخة المطبوعة.</p>
            </section>
        @endif
        @if($kind==='exam') @include('tools.exam-picker') @endif
        @if(isset(App\Services\DocumentCatalog::COLUMNS[$kind])) @include('tools.register') @endif
        <div class="flex items-center gap-2 flex-wrap">
            <x-ui.button type="submit" :disabled="$kind==='exam' && $questions->isEmpty()">حفظ ومعاينة <x-icon name="arrow"/></x-ui.button>
            <x-ui.button variant="outline" :href="route('tools.list',$kind)">إلغاء</x-ui.button>
        </div>
    </form>
    @endif
</x-platform>
