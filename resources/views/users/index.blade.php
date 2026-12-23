<x-platform :title="auth()->user()->can('owner') ? 'المستخدمون' : 'المعلمون'">
    <section class="bg-canvas border border-line rounded-card p-4 sm:p-5">
        <div class="flex flex-wrap justify-between items-center gap-3 mb-4">
            <h2 class="ds-section-title">الحسابات ({{ $users->total() }})</h2>
            @can('manage-users')
                <x-ui.button variant="saudi" size="sm" :href="route('users.create')">
                    <x-icon name="add"/> {{ auth()->user()->can('owner') ? 'إضافة مستخدم' : 'إضافة معلم' }}
                </x-ui.button>
            @endcan
        </div>

        <form class="flex flex-wrap gap-2.5 items-center pb-4 border-b border-line" action="{{ route('users.index') }}">
            <input type="search" name="q" value="{{ request()->string('q') }}" placeholder="ابحث بالاسم أو البريد الإلكتروني..." aria-label="البحث" class="ds-focus h-9 border border-line bg-surface px-3 text-sm rounded-control grow min-w-48 focus:border-brand-saudi focus:bg-canvas" maxlength="100">
            @can('owner')
                <select name="role" aria-label="الدور" class="ds-focus h-9 border border-line bg-surface px-3 text-xs rounded-control">
                    <option value="">كل الأدوار</option>
                    @foreach(App\Role::cases() as $role)
                        <option value="{{ $role->value }}" @selected(request('role') === $role->value)>{{ $role->label() }}</option>
                    @endforeach
                </select>
            @endcan
            <select name="status" aria-label="الحالة" class="ds-focus h-9 border border-line bg-surface px-3 text-xs rounded-control">
                <option value="">كل الحالات</option>
                <option value="active" @selected(request('status') === 'active')>نشط</option>
                <option value="inactive" @selected(request('status') === 'inactive')>موقوف</option>
            </select>
            <x-ui.button variant="obsidian" size="sm" type="submit">بحث</x-ui.button>
            @if(request()->anyFilled(['q', 'role', 'status']))
                <a class="text-xs font-medium text-brand-saudi hover:underline" href="{{ route('users.index') }}">مسح</a>
            @endif
        </form>

        <x-members :users="$users"/>
        <x-pages :items="$users"/>
    </section>
    <x-confirm-delete/>
</x-platform>
