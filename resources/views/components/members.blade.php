@props(['users','compact'=>false])
<div class="divide-y divide-line">
@forelse($users as $member)
<div class="flex items-center flex-wrap gap-3 py-4">
<span class="size-10 shrink-0 grid place-items-center font-medium rounded-full bg-brand-cobalt-soft text-brand-cobalt">{{ mb_substr($member->name,0,1) }}</span>
<div class="flex-1 min-w-32"><div class="font-medium break-words">{{ $member->name }}</div><bdi dir="ltr" class="block text-ink-secondary text-sm break-all text-right">{{ $member->email }}</bdi></div>
@if(!$compact && $member->phone)
<bdi dir="ltr" class="text-sm text-ink-secondary">{{ $member->phone }}</bdi>
@endif
<span class="text-sm w-24">{{ $member->role->label() }}</span>
@if(!$compact)<span class="text-sm text-ink-secondary">آخر دخول {{ $member->last_login_at?->format('Y/m/d')??'—' }}</span>@endif
<x-ui.badge :variant="$member->is_active?'success':'danger'">{{ $member->is_active?'نشط':'موقوف' }}</x-ui.badge>
@if(!$compact && $member->is_active && $member->role===App\Role::Teacher && auth()->user()->can('announce'))
<x-ui.button variant="outline" size="sm" :href="route('announcements.index',['teacher'=>$member->id])"><x-icon name="teacher.notifications"/> رسالة</x-ui.button>
@endif
@if(!$compact && $member->is_active && $member->role===App\Role::Teacher && auth()->user()->can('admin'))
<x-ui.button variant="outline" size="sm" :href="route('admin.support.create',['teacher'=>$member->id])"><x-icon name="admin.support.index"/> تذكرة</x-ui.button>
@endif
@can('manage-users')
@if(!$compact)
@php($canManageTarget = $member->role !== App\Role::Owner && (auth()->user()->can('owner') || $member->role === App\Role::Teacher))
@if($canManageTarget || $member->is(auth()->user()))
<x-ui.button variant="outline" size="sm" :href="route('users.devices',$member)"><x-icon name="security.index"/>الأجهزة والسجل</x-ui.button>
@endif
@if($member->role===App\Role::Teacher)
<x-ui.button variant="outline" size="sm" :href="route('users.courses',$member)"><x-icon name="courses"/>المقررات</x-ui.button>
@endif
@if($canManageTarget)
<x-ui.button variant="neutral" size="sm" :href="route('users.edit',$member)"><x-icon name="edit"/>تعديل</x-ui.button>
<button type="button" class="ds-focus cursor-pointer p-1.5 rounded-control border border-transparent text-danger hover:border-red-200 hover:bg-danger-soft" aria-label="حذف {{ $member->name }}"
        data-delete="{{ route('users.destroy',$member) }}" data-name="{{ $member->name }}">
    <x-icon name="trash"/>
</button>
@elseif($member->role===App\Role::Owner && auth()->user()->can('owner'))
<x-ui.button variant="neutral" size="sm" :href="route('account')">حسابي</x-ui.button>
@endif
@endif
@endcan
</div>
@empty
<p class="text-center text-ink-secondary py-12">لا توجد حسابات مطابقة.</p>
@endforelse
</div>
