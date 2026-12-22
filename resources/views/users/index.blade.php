<x-platform :title="auth()->user()->can('manage-users')?'المستخدمون':'المعلمون'">
<section class="bg-white rounded-card p-5 sm:p-7">
<div class="flex justify-between items-center gap-3 mb-6"><h2 class="ds-section-title">الحسابات ({{ $users->total() }})</h2>
@can('manage-users')<x-ui.button variant="cobalt" :href="route('users.create')"><x-icon name="add"/>إضافة مستخدم</x-ui.button>@endcan</div>
<form class="flex flex-wrap gap-3 items-center pb-5 border-b border-line" action="{{ route('users.index') }}">
<input type="search" name="q" value="{{ request()->string('q') }}" placeholder="ابحث بالاسم أو البريد الإلكتروني" aria-label="البحث" class="h-11 bg-surface px-4 rounded-control grow min-w-48" maxlength="100">
@can('manage-users')
<select name="role" aria-label="الدور" class="h-11 bg-surface px-4 rounded-control"><option value="">كل الأدوار</option>
@foreach(App\Role::cases() as $role)<option value="{{ $role->value }}" @selected(request('role')===$role->value)>{{ $role->label() }}</option>@endforeach
</select>@endcan
<select name="status" aria-label="الحالة" class="h-11 bg-surface px-4 rounded-control"><option value="">كل الحالات</option>
<option value="active" @selected(request('status')==='active')>نشط</option><option value="inactive" @selected(request('status')==='inactive')>موقوف</option></select>
<x-ui.button variant="obsidian" type="submit">بحث</x-ui.button>
<a class="text-brand-cobalt" href="{{ route('users.index') }}">مسح</a>
</form>
<x-members :users="$users"/>
<x-pages :items="$users"/>
</section></x-platform>
