@use('App\AcademicSection')
<x-platform title="الهيكل الدراسي">
    <nav aria-label="أقسام الهيكل الدراسي" class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-3 mb-6">
        @foreach(AcademicSection::cases() as $tab)
            <a href="{{ route('academics.index', $tab) }}" @if($tab === $section) aria-current="page" @endif
                @class(['ds-focus rounded-nav border p-4 flex flex-col gap-3 transition-colors',
                    'bg-brand-cobalt text-white border-brand-cobalt'=>$tab === $section,
                    'bg-white border-line hover:border-brand-cobalt-border'=>$tab !== $section,
                    'col-span-2 sm:col-span-1'=>$loop->last])>
                <div class="flex items-center justify-between">
                    <span @class(['text-brand-cobalt'=>$tab !== $section])><x-icon :name="$tab->value"/></span>
                    <strong class="text-xl font-semibold">{{ $counts[$tab->value] }}</strong>
                </div>
                <span class="font-medium">{{ $tab->title() }}</span>
            </a>
        @endforeach
    </nav>

    @php
        $parent = $section->parent();
        $blocked = $parent && $parents->isEmpty();
        $filtered = request()->anyFilled(['q','parent','status','term']);
        $createUrl = route('academics.create', ['section'=>$section] + request()->only('parent','term'));
    @endphp
    <section class="bg-white rounded-card border border-line p-5 sm:p-7">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="ds-section-title">{{ $section->title() }}</h2>
                <p class="text-sm mt-1 text-ink-secondary">
                    {{ match($section) {
                        AcademicSection::Years => 'حدّد بداية كل سنة ونهايتها، ثم أضف فصولها الدراسية.',
                        AcademicSection::Terms => 'اربط كل فصل بسنة دراسية وحدّد مدته.',
                        AcademicSection::Stages => 'أضف المراحل التي تنتمي إليها الصفوف الدراسية.',
                        AcademicSection::Grades => 'نظّم الصفوف حسب المرحلة الدراسية.',
                        AcademicSection::Courses => 'اربط المقرر بصف واحد واختر الفصول التي يُدرّس فيها.',
                    } }}
                </p>
            </div>
            @unless($blocked)
                <x-ui.button variant="cobalt" :href="$createUrl"><x-icon name="add"/> إضافة {{ $section->singular() }}</x-ui.button>
            @endunless
        </div>

        @if($counts[$section->value] || $filtered)
            <form method="get" action="{{ route('academics.index', $section) }}" class="flex items-center flex-wrap gap-3 mt-6">
                <input type="search" name="q" value="{{ request('q') }}" maxlength="120" placeholder="ابحث بالاسم" aria-label="ابحث بالاسم" class="ds-focus h-11 rounded-control bg-surface px-4 flex-1 min-w-44">
                @if($parent)
                    <select name="parent" aria-label="{{ $parent->title() }}" class="ds-focus max-w-full sm:max-w-60 h-11 bg-surface px-3 rounded-control">
                        <option value="">كل {{ $parent->title() }}</option>
                        @include('academics.parents', ['selected'=>request('parent')])
                    </select>
                @endif
                @if($section === AcademicSection::Courses)
                    <select name="term" aria-label="الفصل الدراسي" class="ds-focus max-w-full sm:max-w-60 h-11 bg-surface px-3 rounded-control">
                        <option value="">كل الفصول</option>
                        @foreach($terms as $term)
                            <option value="{{ $term->id }}" @selected(request('term') == $term->id)>{{ $term->academicYear->name }} · {{ $term->name }}</option>
                        @endforeach
                    </select>
                @endif
                <select name="status" aria-label="الحالة" class="ds-focus h-11 bg-surface px-3 rounded-control">
                    <option value="">كل الحالات</option>
                    <option value="active" @selected(request('status') === 'active')>نشط</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>غير نشط</option>
                </select>
                <x-ui.button type="submit" variant="obsidian">بحث</x-ui.button>
                @if($filtered)<a class="text-brand-cobalt" href="{{ route('academics.index',$section) }}">مسح الفلاتر</a>@endif
            </form>
        @endif

        <div class="mt-5 border-t border-line divide-y divide-line">
            @forelse($records as $item)
                <article class="flex flex-wrap items-center gap-4 py-5">
                    <div class="min-w-0 w-full sm:flex-1">
                        <h3 class="font-medium text-lg break-words">{{ $item->name }}</h3>
                        <div class="text-sm text-ink-secondary mt-1 flex flex-wrap gap-x-3 gap-y-1 break-words">
                            @if($item instanceof App\Models\Term)
                                <span>{{ $item->academicYear->name }}</span>
                            @elseif($item instanceof App\Models\Grade)
                                <span>{{ $item->stage->name }}</span>
                            @elseif($item instanceof App\Models\Course)
                                <span>{{ $item->grade->stage->name }} · {{ $item->grade->name }}</span>
                            @endif
                            @if($section->dated())
                                <bdi dir="ltr">{{ $item->starts_on }} — {{ $item->ends_on }}</bdi>
                            @endif
                        </div>
                        @if($item instanceof App\Models\Course)
                            <a href="{{ route('library.index',[$item,'categories']) }}" class="inline-flex items-center gap-2 text-sm text-brand-cobalt mt-2">
                                <x-icon name="library"/> إدارة المحتوى
                            </a>
                            <div class="flex flex-wrap gap-2 mt-2">
                                @forelse($item->terms as $term)
                                    <x-ui.badge variant="cobalt" class="leading-normal">{{ $term->academicYear->name }} · {{ $term->name }}</x-ui.badge>
                                @empty
                                    <span class="text-sm text-ink-muted">لم يُربط بفصل بعد</span>
                                @endforelse
                            </div>
                        @endif
                    </div>
                    @if($section !== AcademicSection::Courses)
                        @php
                            [$next,$count] = match($section) {
                                AcademicSection::Years => [AcademicSection::Terms,$item->terms_count],
                                AcademicSection::Stages => [AcademicSection::Grades,$item->grades_count],
                                default => [AcademicSection::Courses,$item->courses_count],
                            };
                            $filter = $section === AcademicSection::Terms ? 'term' : 'parent';
                        @endphp
                        <a class="text-brand-cobalt text-sm font-medium" href="{{ route('academics.index',['section'=>$next,$filter=>$item->id]) }}">{{ $next->title() }} ({{ $count }})</a>
                    @endif
                    <x-ui.badge :variant="$item->is_active?'success':'neutral'">{{ $item->is_active?'نشط':'غير نشط' }}</x-ui.badge>
                    <div class="flex gap-2 items-center">
                        <x-ui.button variant="neutral" size="sm" :href="route('academics.edit',[$section,$item->id])"><x-icon name="edit"/> تعديل</x-ui.button>
                        <button type="button" class="ds-focus cursor-pointer p-2 rounded-control text-danger hover:bg-danger-soft" aria-label="حذف {{ $item->name }}"
                                data-delete="{{ route('academics.destroy',[$section,$item->id]) }}" data-name="{{ $item->name }}">
                            <x-icon name="trash"/>
                        </button>
                    </div>
                </article>
            @empty
                <div class="py-12 text-center">
                    <span class="mx-auto size-14 rounded-full bg-brand-cobalt-soft text-brand-cobalt grid place-items-center"><x-icon :name="$section->value"/></span>
                    @if($blocked)
                        <p class="my-4">أضف {{ $parent->singular() }} أولًا حتى تتمكن من إضافة {{ $section->singular() }}.</p>
                        <x-ui.button variant="cobalt" :href="route('academics.create',$parent)">إضافة {{ $parent->singular() }}</x-ui.button>
                    @elseif($filtered)
                        <p class="mt-4">لا توجد نتائج مطابقة للبحث.</p>
                    @else
                        <p class="mt-4 font-medium">لم تتم إضافة أي سجلات بعد</p>
                        <p class="mt-1 text-sm text-ink-secondary">ابدأ بإضافة {{ $section->singular() }}، مثل «{{ $section->example() }}».</p>
                    @endif
                </div>
            @endforelse
        </div>
        <x-pages :items="$records"/>
    </section>
    <x-confirm-delete/>
</x-platform>

