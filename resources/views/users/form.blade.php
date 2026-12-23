<x-platform :title="$member->exists ? 'تعديل الحساب' : 'إضافة مستخدم'">
    <form method="post" class="bg-canvas border border-line rounded-card p-5 sm:p-6 grid sm:grid-cols-2 gap-4 max-w-4xl" action="{{ $member->exists ? route('users.update',$member) : route('users.store') }}">
        @csrf
        @if($member->exists) @method('PUT') @endif

        <x-ui.input
            label="الاسم الكامل"
            name="name"
            :value="old('name',$member->name)"
            required
            maxlength="120"
            placeholder="مثال: عبدالله محمد القحطاني"
            hint="الاسم الكامل كما سيظهر في اللوحة والفواتير والتذاكر."
        />

        <x-ui.input
            label="البريد الإلكتروني"
            type="email"
            name="email"
            dir="ltr"
            :value="old('email',$member->email)"
            required
            placeholder="name@example.com"
            hint="يُستخدم لتسجيل الدخول واستلام روابط الاستعادة والفواتير."
        />

        <div>
            <label class="text-xs text-ink-secondary font-medium">الدور
                <select name="role" class="ds-focus mt-1 w-full block h-9 px-3 text-sm rounded-control border border-line bg-canvas focus:border-brand-saudi">
                    @foreach(App\Role::cases() as $role)
                        @continue($role === App\Role::Owner || ($role === App\Role::Admin && ! auth()->user()->can('owner')))
                        <option value="{{ $role->value }}" @selected(old('role',$member->role?->value??'teacher')===$role->value)>{{ $role->label() }}</option>
                    @endforeach
                </select>
            </label>
            <p class="mt-1 text-xs text-ink-muted">المعلم يتصفّح المقررات، بينما الأدمن يدير المحتوى والمستخدمين.</p>
        </div>

        <div>
            <label class="text-xs text-ink-secondary font-medium">حالة الحساب
                <select name="is_active" class="ds-focus mt-1 w-full block h-9 px-3 text-sm rounded-control border border-line bg-canvas focus:border-brand-saudi">
                    <option value="1">نشط</option>
                    <option value="0" @selected(!old('is_active',$member->is_active??true))>موقوف</option>
                </select>
            </label>
            <p class="mt-1 text-xs text-ink-muted">إيقاف الحساب يمنع المستخدم من الدخول ويُنهي جلساته فورًا.</p>
        </div>

        <div class="sm:col-span-2">
            <x-ui.input
                label="رقم الهاتف"
                type="tel"
                name="phone"
                dir="ltr"
                autocomplete="tel"
                maxlength="32"
                :value="old('phone',$member->phone)"
                placeholder="05XXXXXXXX"
                hint="رقم جوال سعودي بصيغة 05XXXXXXXX لاستلام رموز التحقق والتواصل."
            />
        </div>

        <x-new-password :optional="$member->exists"/>

        <div class="sm:col-span-2 flex gap-2.5 border-t border-line pt-4">
            <x-ui.button variant="saudi" type="submit">حفظ الحساب</x-ui.button>
            <x-ui.button variant="neutral" :href="route('users.index')">إلغاء</x-ui.button>
        </div>
    </form>
</x-platform>
