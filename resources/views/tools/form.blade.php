@php
    [$title,$icon,$hint,$singular]=App\Services\DocumentCatalog::TYPES[$kind];
    $style=old('template',$doc?->template??'modern');
@endphp
<x-platform :title="($doc?'تعديل ':'إنشاء ').$singular">
    <form method="post" data-turbo="false" enctype="multipart/form-data" action="{{ $doc?route('tools.update',[$kind,$doc->id]):route('tools.store',$kind) }}" class="max-w-5xl mx-auto space-y-4">
        @csrf
        @if($doc) @method('PUT') @endif
        <a href="{{ route('tools.list',$kind) }}" class="inline-block text-sm text-brand-saudi hover:underline">العودة إلى {{ $title }}</a>
        <section class="p-4 sm:p-5 bg-canvas rounded-card border border-line space-y-4">
            <x-ui.input name="title" required :maxlength="$kind==='certificate'?65:150" :label="$kind==='cv'?'اسم المستند في قائمتي':'عنوان المستند'" :value="old('title',$doc?->title??($kind==='certificate'?$singular:''))" :placeholder="$singular"/>
            <fieldset>
                <legend class="text-xs font-medium text-ink-secondary mb-2">قالب الطباعة</legend>
                <div class="grid grid-cols-3 gap-2 sm:gap-3">
                    @foreach(App\Services\DocumentCatalog::TEMPLATES as $key=>$label)
                        <label class="flex items-center flex-wrap gap-2 p-2 sm:p-3 cursor-pointer border border-line bg-canvas rounded-control has-checked:border-brand-saudi has-checked:bg-brand-saudi-soft text-sm">
                            <input type="radio" name="template" value="{{ $key }}" @checked($style===$key) class="size-4 accent-brand-saudi">
                            <span>{{ $label }}</span>
                            <span aria-hidden="true" @class(['ms-auto hidden sm:grid w-12 h-14 p-1.5 bg-white border border-line items-center gap-1','border-t-4 border-t-brand-saudi'=>$key==='modern','border-double border-4 border-sky-900'=>$key==='classic'])>
                                <span @class(['h-1 w-3/4','bg-brand-saudi'=>$key==='modern','bg-sky-900 mx-auto'=>$key==='classic','bg-ink-secondary'=>$key==='simple'])></span>
                                @foreach([1,2,3,4] as $line)<span class="h-0.5 bg-line-strong"></span>@endforeach
                            </span>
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
                    @endphp
                    @if($field[1]==='area')
                        <label @class(['text-xs text-ink-secondary font-medium','sm:col-span-2'=>$kind==='certificate'])>
                            {{ $label }}
                            <textarea name="fields[{{ $key }}]" rows="{{ $key==='recipients'?5:3 }}" maxlength="{{ $key==='reason'?260:4000 }}" @required($required) class="ds-focus mt-1 w-full rounded-control border border-line resize-y p-3 font-normal text-ink text-sm leading-6">{{ $value }}</textarea>
                        </label>
                    @else
                        <x-ui.input :name="'fields['.$key.']'" :label="$label" :type="$field[1]" :value="$value" :required="$required" :maxlength="$kind==='certificate'?70:160"/>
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
</x-platform>
