<x-platform :title="$member->exists?'تعديل الحساب':'إضافة مستخدم'">
<form method="post" class="bg-white rounded-card p-6 sm:p-9 grid sm:grid-cols-2 gap-6 max-w-4xl" action="{{ $member->exists?route('users.update',$member):route('users.store') }}">
@csrf
@if($member->exists) @method('PUT') @endif
<x-ui.input label="الاسم الكامل" name="name" :value="old('name',$member->name)" required maxlength="120"/>
<x-ui.input label="البريد الإلكتروني" type="email" name="email" dir="ltr" :value="old('email',$member->email)" required/>
<label class="text-xs text-ink-secondary font-medium">الدور
<select name="role" class="mt-1.5 w-full block h-11 px-4 text-sm rounded-control bg-surface-subtle">
@foreach(App\Role::cases() as $role)
@continue($role===App\Role::Owner)
<option value="{{ $role->value }}" @selected(old('role',$member->role?->value??'teacher')===$role->value)>{{ $role->label() }}</option>
@endforeach
</select></label>
<label class="text-xs text-ink-secondary font-medium">حالة الحساب
<select name="is_active" class="mt-1.5 w-full block h-11 px-4 text-sm rounded-control bg-surface-subtle">
<option value="1">نشط</option><option value="0" @selected(!old('is_active',$member->is_active??true))>موقوف</option></select></label>
<div class="sm:col-span-2">
<x-ui.input label="رقم الهاتف" type="tel" name="phone" dir="ltr" autocomplete="tel" maxlength="32" :value="old('phone',$member->phone)"/>
</div>
<x-new-password :optional="$member->exists"/>
<div class="sm:col-span-2 flex gap-3"><x-ui.button variant="cobalt" type="submit">حفظ الحساب</x-ui.button>
<x-ui.button variant="neutral" :href="route('users.index')">إلغاء</x-ui.button></div>
</form></x-platform>
