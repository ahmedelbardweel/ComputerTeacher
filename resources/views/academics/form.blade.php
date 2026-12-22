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
            <x-ui.input
                label="الاسم"
                name="name"
                required
                maxlength="120"
                :value="old('name',$item->name)"
                :placeholder="'مثال: '.$section->example()"
                :hint="match($section) {
                    AcademicSection::Years => 'أدخل اسم السنة الدراسية كما يظهر في التقويم (مثال: 1447 هـ أو 2026-2027).',
                    AcademicSection::Terms => 'اسم الفصل الدراسي بوضوح (مثال: الفصل الدراسي الأول).',
                    AcademicSection::Stages => 'اسم المرحلة التعليمية (مثال: المرحلة المتوسطة أو الثانوية).',
                    AcademicSection::Grades => 'اسم الصف داخل المرحلة (مثال: الأول ثانوي أو الثاني متوسط).',
                    AcademicSection::Courses => 'اسم المقرر الدراسي كما سيظهر للمعلمين (مثال: تقنية رقمية 1).',
                }"
            />
            <div>
                <label class="text-xs font-medium text-ink-secondary">الحالة
                    <select name="is_active" class="ds-focus mt-1 w-full block h-9 px-3 text-sm rounded-control border border-line bg-canvas focus:border-brand-saudi">
                        <option value="1">نشط</option>
                        <option value="0" @selected(!old('is_active',$item->is_active??true))>غير نشط</option>
                    </select>
                </label>
                <p class="mt-1 text-xs text-ink-muted">العناصر غير النشطة تبقى محفوظة للإدارة ولا تظهر للمعلمين.</p>
            </div>
            @if($key = $section->foreignKey())
                <div class="sm:col-span-2">
                    <label class="text-xs font-medium text-ink-secondary">{{ $section->parent()->title() }}
                        <select name="{{ $key }}" required class="ds-focus mt-1 w-full block h-9 px-3 text-sm rounded-control border border-line bg-canvas focus:border-brand-saudi">
                            <option value="">اختر {{ $section->parent()->singular() }}</option>
                            @include('academics.parents',['selected'=>old($key,$item->{$key} ?? request()->integer('parent'))])
                        </select>
                    </label>
                    <p class="mt-1 text-xs text-ink-muted">اربط هذا {{ $section->singular() }} بـ {{ $section->parent()->singular() }} الصحيح لترتيب الهيكل الدراسي.</p>
                </div>
            @endif
            @if($section->dated())
                <x-ui.input label="تاريخ البداية" type="date" name="starts_on" :value="old('starts_on',$item->starts_on)" dir="ltr" required hint="تاريخ بداية الإتاحة الفعلي (بالتقويم الميلادي)."/>
                <x-ui.input label="تاريخ النهاية" type="date" name="ends_on" :value="old('ends_on',$item->ends_on)" dir="ltr" required hint="تاريخ انتهاء الفترة، ويجب أن يكون بعد تاريخ البداية."/>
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
