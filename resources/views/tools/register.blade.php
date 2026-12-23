@php
    $columns=App\Services\DocumentCatalog::COLUMNS[$kind];
    $rows=array_values((array)old('rows',$doc->data['rows']??[])) ?: [[]];
@endphp
<section data-register class="p-4 rounded-card bg-canvas border border-line">
    <div class="flex items-center justify-between gap-3 flex-wrap mb-3">
        <h2 class="ds-section-title">{{ $kind==='tracking'?'متابعة الطلاب':'متابعة المجموعات' }}</h2>
        <span class="text-xs text-ink-secondary">حتى 100 صف</span>
    </div>
    <div data-rows class="divide-y divide-line">
        @foreach($rows as $index=>$row)
            <div data-row class="py-3 grid grid-cols-2 lg:flex gap-2 items-end">
                @foreach($columns as $key=>$label)
                    <x-ui.input :name="'rows['.$index.']['.$key.']'" :label="$label" :value="$row[$key]??''" :placeholder="App\Services\DocumentCatalog::placeholder($key, $kind)" maxlength="160" :required="$key==='name'"/>
                @endforeach
                <x-ui.button size="sm" variant="ghost" class="text-danger mb-0.5" data-remove-row aria-label="حذف الصف"><x-icon name="trash"/></x-ui.button>
            </div>
        @endforeach
    </div>
    <x-ui.button data-add-row variant="outline"><x-icon name="add"/> إضافة صف</x-ui.button>
</section>
