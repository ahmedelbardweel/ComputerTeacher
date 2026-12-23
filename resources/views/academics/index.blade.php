@use('App\AcademicSection')
@php
    $steps = AcademicSection::cases();
    $currentIndex = array_search($section, $steps, true);
    $nextStep = $steps[$currentIndex + 1] ?? null;
    $stepProgress = count($steps) > 1 ? round(($currentIndex / (count($steps) - 1)) * 100) : 0;
@endphp
<x-platform title="هيكلة الدراسة والمراحل التعليمية">
    {{-- 5-Step Academic Hierarchy Cards + Vertical Stems & Filled Horizontal Stage Track --}}
    <nav aria-label="خطوات بناء الهيكل الدراسي" class="mb-5">
        <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-3">
            @foreach($steps as $index => $tab)
                @php
                    $isCurrent = $tab === $section;
                    $isDone = $counts[$tab->value] > 0;
                    $stemActive = $isCurrent || $index <= $currentIndex || $isDone;
                    $prevFilled = $index > 0 && $index <= $currentIndex;
                    $nextFilled = ! $loop->last && $index < $currentIndex;
                    $prevSoft = $index > 0 && ! $prevFilled && $counts[$steps[$index - 1]->value] > 0 && $isDone;
                    $nextSoft = ! $loop->last && ! $nextFilled && $isDone && $counts[$steps[$index + 1]->value] > 0;
                @endphp
                <div @class(['flex flex-col', 'col-span-2 sm:col-span-1' => $loop->last])>
                    {{-- Original Clean Card --}}
                    <a href="{{ route('academics.index', $tab) }}" @if($isCurrent) aria-current="page" @endif
                        @class([
                            'ds-focus rounded-nav border p-4 flex flex-col gap-3 transition-colors',
                            'bg-brand-saudi text-white border-brand-saudi' => $isCurrent,
                            'bg-canvas border-line hover:border-line-strong' => ! $isCurrent,
                        ])>
                        <div class="flex items-center justify-between">
                            <span @class(['text-brand-saudi' => ! $isCurrent, 'text-white' => $isCurrent])><x-icon :name="$tab->value"/></span>
                            <strong class="text-xl font-semibold tabular-nums">{{ $counts[$tab->value] }}</strong>
                        </div>
                        <span class="font-medium">{{ $tab->title() }}</span>
                    </a>

                    {{-- Vertical Stem from Bottom Center -> Horizontal Filled Track -> مرحله X --}}
                    <div class="hidden xl:flex flex-col items-center">
                        {{-- Vertical stem connected cleanly to bottom center of card --}}
                        <span @class([
                            '-mt-px h-5 w-[2px] transition-colors',
                            'bg-brand-saudi' => $stemActive,
                            'bg-line-strong' => ! $stemActive,
                        ])></span>

                        {{-- Horizontal Track Segment + Center Junction Dot --}}
                        <div class="relative flex h-3.5 w-full items-center justify-center">
                            @if($index > 0)
                                <div class="absolute start-[-6px] h-2 w-[calc(50%+6px)] border-y border-line bg-surface overflow-hidden">
                                    @if($prevFilled)
                                        <div class="h-full w-full bg-brand-saudi transition-all duration-300"></div>
                                    @elseif($prevSoft)
                                        <div class="h-full w-full bg-brand-saudi/35 transition-all duration-300"></div>
                                    @endif
                                </div>
                            @endif

                            @if(! $loop->last)
                                <div class="absolute end-[-6px] h-2 w-[calc(50%+6px)] border-y border-line bg-surface overflow-hidden">
                                    @if($nextFilled)
                                        <div class="h-full w-full bg-brand-saudi transition-all duration-300"></div>
                                    @elseif($nextSoft)
                                        <div class="h-full w-full bg-brand-saudi/35 transition-all duration-300"></div>
                                    @endif
                                </div>
                            @endif

                            <a href="{{ route('academics.index', $tab) }}" aria-label="مرحلة {{ $index + 1 }}: {{ $tab->title() }}"
                                @class([
                                    'relative z-10 size-3.5 rounded-full border-2 transition-all',
                                    'bg-brand-saudi border-brand-saudi ring-4 ring-brand-saudi-soft' => $isCurrent,
                                    'bg-brand-saudi border-brand-saudi' => ! $isCurrent && ($index < $currentIndex || $isDone),
                                    'bg-canvas border-line-strong hover:border-line-strong' => ! $isCurrent && ! ($index < $currentIndex || $isDone),
                                ])></a>
                        </div>

                        <a href="{{ route('academics.index', $tab) }}" @class([
                            'mt-1.5 text-[11px] font-semibold transition-colors',
                            'text-brand-saudi' => $isCurrent,
                            'text-ink-secondary hover:text-brand-saudi' => ! $isCurrent,
                        ])>مرحلة {{ $index + 1 }}</a>
                    </div>
                </div>
            @endforeach
        </div>
    </nav>

    @php
        $parent = $section->parent();
        $blocked = $parent && $parents->isEmpty();
        $filtered = request()->anyFilled(['q','parent','status','term']);
        $createUrl = route('academics.create', ['section'=>$section] + request()->only('parent','term'));
    @endphp
    <section class="bg-canvas rounded-card border border-line p-4 sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="ds-section-title">{{ $section->title() }}</h2>
                <p class="text-xs mt-0.5 text-ink-muted">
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
                <x-ui.button variant="saudi" :href="$createUrl"><x-icon name="add"/> إضافة {{ $section->singular() }}</x-ui.button>
            @endunless
        </div>

        @if($counts[$section->value] || $filtered)
            <form method="get" action="{{ route('academics.index', $section) }}" class="flex items-center flex-wrap gap-2.5 mt-4">
                <input type="search" name="q" value="{{ request('q') }}" maxlength="120" placeholder="ابحث باسم {{ $section->singular() }}..." aria-label="ابحث بالاسم" class="ds-focus h-9 rounded-control border border-line bg-surface px-3 text-sm flex-1 min-w-44 focus:border-brand-saudi focus:bg-canvas">
                @if($parent)
                    <select name="parent" aria-label="{{ $parent->title() }}" class="ds-focus max-w-full sm:max-w-56 h-9 border border-line bg-surface px-3 text-xs rounded-control">
                        <option value="">كل {{ $parent->title() }}</option>
                        @include('academics.parents', ['selected'=>request('parent')])
                    </select>
                @endif
                @if($section === AcademicSection::Courses)
                    <select name="term" aria-label="الفصل الدراسي" class="ds-focus max-w-full sm:max-w-56 h-9 border border-line bg-surface px-3 text-xs rounded-control">
                        <option value="">كل الفصول</option>
                        @foreach($terms as $term)
                            <option value="{{ $term->id }}" @selected(request('term') == $term->id)>{{ $term->academicYear->name }} · {{ $term->name }}</option>
                        @endforeach
                    </select>
                @endif
                <select name="status" aria-label="الحالة" class="ds-focus h-9 border border-line bg-surface px-3 text-xs rounded-control">
                    <option value="">كل الحالات</option>
                    <option value="active" @selected(request('status') === 'active')>نشط</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>غير نشط</option>
                </select>
                <x-ui.button type="submit" variant="obsidian" size="sm">بحث</x-ui.button>
                @if($filtered)<a class="text-xs font-medium text-brand-saudi hover:underline" href="{{ route('academics.index',$section) }}">مسح الفلاتر</a>@endif
            </form>
        @endif

        @if($section === AcademicSection::Courses)
            <div class="mt-4 pt-4 border-t border-line grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                @forelse($records as $item)
                    <article class="flex flex-col overflow-hidden rounded-card border border-line bg-canvas transition-all hover:border-line-strong min-w-0">
                        <div class="flex flex-1 flex-col gap-3.5 p-4">
                            {{-- Top Row: Icon + Status Badge --}}
                            <div class="flex items-start justify-between gap-2">
                                <span class="size-10 shrink-0 grid place-items-center rounded-nav border border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi">
                                    <x-icon name="courses"/>
                                </span>
                                <x-ui.badge :variant="$item->is_active ? 'saudi' : 'warning'">{{ $item->is_active ? 'نشط' : 'غير نشط' }}</x-ui.badge>
                            </div>

                            {{-- Course Title & Stage/Grade --}}
                            <div class="min-w-0">
                                <h3 class="text-base font-bold text-ink break-words">{{ $item->name }}</h3>
                                <p class="mt-0.5 text-xs text-ink-secondary break-words">{{ $item->grade->stage->name }} · {{ $item->grade->name }}</p>
                            </div>

                            {{-- Linked Terms --}}
                            <div class="flex flex-wrap gap-1.5">
                                @forelse($item->terms as $term)
                                    <x-ui.badge variant="mint" class="leading-normal">{{ $term->academicYear->name }} · {{ $term->name }}</x-ui.badge>
                                @empty
                                    <span class="text-xs text-ink-muted">لم يُربط بفصل بعد</span>
                                @endforelse
                            </div>

                            {{-- Unified Stats Box --}}
                            <div class="mt-auto grid grid-cols-3 divide-x divide-line rtl:divide-x-reverse rounded-control border border-line bg-surface py-2.5 text-center">
                                @foreach([['الوحدات', $item->units_count ?? 0], ['الدروس', $item->lessons_count ?? 0], ['الملفات', $item->files_count ?? 0]] as [$label, $count])
                                    <div class="px-1">
                                        <strong class="block text-base font-bold text-ink tabular-nums">{{ $count }}</strong>
                                        <span class="block text-[11px] text-ink-muted">{{ $label }}</span>
                                    </div>
                                @endforeach
                            </div>

                            {{-- Action Buttons --}}
                            <div class="flex items-center gap-2">
                                <x-ui.button :variant="$item->is_active ? 'saudi' : 'outline'" size="sm" class="flex-1" :href="route('library.index', [$item, 'categories'])">
                                    إدارة المحتوى <x-icon name="arrow"/>
                                </x-ui.button>
                                <x-ui.button variant="neutral" size="sm" :href="route('academics.edit', [$section, $item->id])"><x-icon name="edit"/> تعديل</x-ui.button>
                                <button type="button" class="ds-focus cursor-pointer p-1.5 rounded-control border border-transparent text-danger hover:border-red-200 hover:bg-danger-soft" aria-label="حذف {{ $item->name }}"
                                        data-delete="{{ route('academics.destroy', [$section, $item->id]) }}" data-name="{{ $item->name }}">
                                    <x-icon name="trash"/>
                                </button>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full py-10 text-center">
                        <span class="mx-auto size-12 rounded-card border border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi grid place-items-center"><x-icon :name="$section->value"/></span>
                        @if($blocked)
                            <p class="my-3 text-sm">أضف {{ $parent->singular() }} أولًا حتى تتمكن من إضافة {{ $section->singular() }}.</p>
                            <x-ui.button variant="saudi" :href="route('academics.create',$parent)">إضافة {{ $parent->singular() }}</x-ui.button>
                        @elseif($filtered)
                            <p class="mt-3 text-sm">لا توجد نتائج مطابقة للبحث.</p>
                        @else
                            <p class="mt-3 text-sm font-semibold">لم تتم إضافة أي سجلات بعد</p>
                            <p class="mt-1 text-xs text-ink-secondary">ابدأ بإضافة {{ $section->singular() }}، مثل «{{ $section->example() }}».</p>
                        @endif
                    </div>
                @endforelse
            </div>
        @else
        <div class="mt-4 border-t border-line divide-y divide-line">
            @forelse($records as $item)
                <article class="flex flex-wrap items-center gap-3 py-3.5">
                    <div class="min-w-0 w-full sm:flex-1">
                        <h3 class="font-semibold text-base break-words">{{ $item->name }}</h3>
                        <div class="text-xs text-ink-secondary mt-1 flex flex-wrap gap-x-3 gap-y-1 break-words">
                            @if($item instanceof App\Models\Term)
                                <span>{{ $item->academicYear->name }}</span>
                            @elseif($item instanceof App\Models\Grade)
                                <span>{{ $item->stage->name }}</span>
                            @endif
                            @if($section->dated())
                                <bdi dir="ltr">{{ $item->starts_on }} — {{ $item->ends_on }}</bdi>
                            @endif
                        </div>
                    </div>
                    @php
                        [$next,$count] = match($section) {
                            AcademicSection::Years => [AcademicSection::Terms,$item->terms_count],
                            AcademicSection::Stages => [AcademicSection::Grades,$item->grades_count],
                            default => [AcademicSection::Courses,$item->courses_count],
                        };
                        $filter = $section === AcademicSection::Terms ? 'term' : 'parent';
                    @endphp
                    <a class="text-brand-saudi text-xs font-semibold hover:underline" href="{{ route('academics.index',['section'=>$next,$filter=>$item->id]) }}">{{ $next->title() }} ({{ $count }})</a>
                    <x-ui.badge :variant="$item->is_active?'success':'neutral'">{{ $item->is_active?'نشط':'غير نشط' }}</x-ui.badge>
                    <div class="flex gap-2 items-center">
                        <x-ui.button variant="neutral" size="sm" :href="route('academics.edit',[$section,$item->id])"><x-icon name="edit"/> تعديل</x-ui.button>
                        <button type="button" class="ds-focus cursor-pointer p-1.5 rounded-control border border-transparent text-danger hover:border-red-200 hover:bg-danger-soft" aria-label="حذف {{ $item->name }}"
                                data-delete="{{ route('academics.destroy',[$section,$item->id]) }}" data-name="{{ $item->name }}">
                            <x-icon name="trash"/>
                        </button>
                    </div>
                </article>
            @empty
                <div class="py-10 text-center">
                    <span class="mx-auto size-12 rounded-card border border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi grid place-items-center"><x-icon :name="$section->value"/></span>
                    @if($blocked)
                        <p class="my-3 text-sm">أضف {{ $parent->singular() }} أولًا حتى تتمكن من إضافة {{ $section->singular() }}.</p>
                        <x-ui.button variant="saudi" :href="route('academics.create',$parent)">إضافة {{ $parent->singular() }}</x-ui.button>
                    @elseif($filtered)
                        <p class="mt-3 text-sm">لا توجد نتائج مطابقة للبحث.</p>
                    @else
                        <p class="mt-3 text-sm font-semibold">لم تتم إضافة أي سجلات بعد</p>
                        <p class="mt-1 text-xs text-ink-secondary">ابدأ بإضافة {{ $section->singular() }}، مثل «{{ $section->example() }}».</p>
                    @endif
                </div>
            @endforelse
        </div>
        @endif
        <x-pages :items="$records"/>
    </section>
    <x-confirm-delete/>
</x-platform>
