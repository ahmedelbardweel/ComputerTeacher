@use('App\AcademicSection')
<x-platform :title="($item->exists ? 'تعديل ' : 'إضافة ').$section->singular()">
    <a href="{{ route('academics.index',$section) }}" class="inline-flex gap-2 items-center text-brand-cobalt mb-5">
        <span class="rotate-180"><x-icon name="arrow"/></span> العودة إلى {{ $section->title() }}
    </a>
    @if($section->parent() && $parents->isEmpty())
        <section class="bg-white border border-line rounded-card p-7">
            <p class="mb-5">يلزم إضافة {{ $section->parent()->singular() }} أولًا.</p>
            <x-ui.button variant="cobalt" :href="route('academics.create',$section->parent())">إضافة {{ $section->parent()->singular() }}</x-ui.button>
        </section>
    @else
        <form class="bg-white border border-line rounded-card p-6 sm:p-8 max-w-4xl grid gap-6 sm:grid-cols-2" method="post"
              action="{{ $item->exists ? route('academics.update',[$section,$item->id]) : route('academics.store',$section) }}">
            @csrf
            @if($item->exists) @method('PUT') @endif
            <x-ui.input label="الاسم" name="name" required maxlength="120" :value="old('name',$item->name)" :placeholder="'مثال: '.$section->example()"/>
            <label class="text-xs font-medium text-ink-secondary">الحالة
                <select name="is_active" class="ds-focus mt-1.5 w-full block h-11 px-4 text-sm rounded-control bg-surface-subtle">
                    <option value="1">نشط</option>
                    <option value="0" @selected(!old('is_active',$item->is_active??true))>غير نشط</option>
                </select>
            </label>
            @if($key = $section->foreignKey())
                <label class="text-xs font-medium text-ink-secondary sm:col-span-2">{{ $section->parent()->title() }}
                    <select name="{{ $key }}" required class="ds-focus mt-1.5 w-full block h-11 px-4 text-sm rounded-control bg-surface-subtle">
                        <option value="">اختر {{ $section->parent()->singular() }}</option>
                        @include('academics.parents',['selected'=>old($key,$item->{$key} ?? request()->integer('parent'))])
                    </select>
                </label>
            @endif
            @if($section->dated())
                <x-ui.input label="تاريخ البداية" type="date" name="starts_on" :value="old('starts_on',$item->starts_on)" dir="ltr" required/>
                <x-ui.input label="تاريخ النهاية" type="date" name="ends_on" :value="old('ends_on',$item->ends_on)" dir="ltr" required/>
            @endif
            @if($section === AcademicSection::Courses)
                @php
                    $selected = session()->hasOldInput() ? (array)old('terms',[]) : ($item->exists ? $item->terms->modelKeys() : [request()->integer('term')]);
                @endphp
                <fieldset class="sm:col-span-2">
                    <legend class="ds-section-title">الفصول الدراسية</legend>
                    <p class="mt-2 text-sm text-ink-secondary">يمكنك اختيار أكثر من فصل أو حفظ المقرر الآن وربطه لاحقًا.</p>
                    @forelse($terms->groupBy('academic_year_id') as $group)
                        <h3 class="mt-5 font-medium">{{ $group->first()->academicYear->name }}</h3>
                        <div class="mt-2 grid gap-2 sm:grid-cols-2">
                            @foreach($group as $term)
                                <label class="flex items-center gap-3 p-3 cursor-pointer rounded-control border border-line has-checked:border-brand-cobalt has-checked:bg-brand-cobalt-soft">
                                    <input class="size-4 accent-brand-cobalt" type="checkbox" name="terms[]" value="{{ $term->id }}" @checked(in_array($term->id,$selected))>
                                    <span class="break-words">{{ $term->name }}</span>
                                    @if(!$term->is_active || !$term->academicYear->is_active)<x-ui.badge variant="neutral">غير نشط</x-ui.badge>@endif
                                </label>
                            @endforeach
                        </div>
                    @empty
                        <p class="mt-4 text-sm">لا توجد فصول مضافة بعد.</p>
                    @endforelse
                </fieldset>
            @endif
            <div class="sm:col-span-2 border-t border-line pt-5 flex gap-3">
                <x-ui.button variant="cobalt" type="submit">{{ $item->exists?'حفظ التعديلات':'حفظ' }}</x-ui.button>
                <x-ui.button variant="neutral" :href="route('academics.index',$section)">إلغاء</x-ui.button>
            </div>
        </form>
    @endif
</x-platform>
