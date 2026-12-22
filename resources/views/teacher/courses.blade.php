<x-platform title="المقررات الدراسية">
    <form action="{{ route('teacher.courses') }}" class="bg-white border border-line p-5 rounded-card mb-6 flex flex-wrap gap-3 items-center">
        <input class="ds-focus rounded-control bg-surface h-11 px-4 grow min-w-40" aria-label="اسم المقرر أو الصف" placeholder="ابحث باسم المقرر أو الصف" name="q" type="search" maxlength="120" value="{{ request('q') }}">
        <select name="stage" aria-label="المرحلة" class="ds-focus h-11 rounded-control bg-surface px-3 max-w-full sm:max-w-52">
            <option value="">كل المراحل</option>
            @foreach($stages as $stage)<option value="{{ $stage->id }}" @selected(request('stage')==$stage->id)>{{ $stage->name }}</option>@endforeach
        </select>
        <select name="term" aria-label="الفصل الدراسي" class="ds-focus h-11 rounded-control bg-surface px-3 max-w-full sm:max-w-64">
            <option value="">كل الفصول</option>
            @foreach($terms as $term)<option value="{{ $term->id }}" @selected(request('term')==$term->id)>{{ $term->academicYear->name }} · {{ $term->name }}</option>@endforeach
        </select>
        <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" name="activated" value="1" class="size-4 accent-brand-cobalt" @checked(request()->boolean('activated'))> المفعّلة فقط
        </label>
        <x-ui.button variant="cobalt" type="submit">بحث</x-ui.button>
        <x-ui.button variant="outline" :href="route('teacher.courses.order')"><x-icon name="sort"/> تخصيص الترتيب</x-ui.button>
        @if(request()->anyFilled(['q','stage','term','activated']))<a class="text-brand-cobalt" href="{{ route('teacher.courses') }}">مسح الفلاتر</a>@endif
    </form>
    @include('teacher.cards')
    <x-pages :items="$courses"/>
</x-platform>
