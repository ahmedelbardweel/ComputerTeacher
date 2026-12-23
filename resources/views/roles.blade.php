<x-platform title="الأدوار والصلاحيات">
    @can('owner')
        <section class="bg-canvas border border-line rounded-card p-5 mb-5">
            <h2 class="ds-section-title">تخصيص صلاحيات الأدمن</h2>
            <p class="text-xs text-ink-secondary mt-1 mb-3">تبقى إدارة المالك والنسخ الاحتياطي والإعدادات الحساسة محصورة بالمالك.</p>
            @forelse($admins as $admin)
            <details class="py-3 border-t border-line">
                <summary class="cursor-pointer text-sm">{{ $admin->name }} · <bdi>{{ $admin->email }}</bdi></summary>
                <form data-turbo="false" method="post" action="{{ route('roles.save',$admin) }}" class="mt-4">
                    @csrf @method('PUT')
                    <div class="grid sm:grid-cols-2 gap-3 mb-4">
                        @foreach(App\Role::CUSTOM as $ability=>$label)
                            <label class="flex gap-2 text-sm"><input type="checkbox" name="permissions[]" value="{{ $ability }}" @checked(in_array($ability,$admin->staff_permissions??array_keys(App\Role::CUSTOM))) class="accent-brand-saudi">{{ $label }}</label>
                        @endforeach
                    </div>
                    <x-ui.button type="submit">حفظ الصلاحيات</x-ui.button>
                </form>
            </details>
            @empty<p>لا توجد حسابات أدمن.</p>@endforelse
        </section>
    @endcan
    <h2 class="ds-section-title mb-3">الصلاحيات الافتراضية للأدوار</h2>
    <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-5">
        @foreach(App\Role::cases() as $role)
            <section class="p-6 rounded-card bg-white">
                <div class="flex items-center gap-3 mb-4">
                    <span class="text-brand-cobalt"><x-icon name="roles"/></span>
                    <h2 class="ds-section-title">{{ $role->label() }}</h2>
                    @if(auth()->user()->role === $role)
                        <x-ui.badge variant="lime">دورك</x-ui.badge>
                    @endif
                </div>
                <ul class="space-y-3 text-ink-secondary">
                    <li>عرض الحساب الشخصي وتغيير كلمة المرور</li>
                    <li>{{ $role->allows('teacher')?'فتح تذاكر الدعم ومتابعة الردود والمرفقات':'إدارة تذاكر المعلمين والرد عليها وإرفاق الملفات' }}</li>
                    @if($role->allows('teacher'))
                        <li>تصفّح المقررات والدروس وتحميل الملفات المجانية والمفعّلة</li>
                    @endif
                    @if($role->allows('admin'))
                        <li>عرض ملخص الإدارة والصلاحيات</li>
                    @endif
                    @if($role->allows('manage-content'))
                        <li>إدارة السنوات والفصول والمراحل والصفوف والمقررات</li>
                        <li>الإشراف على المحتوى وإدارة التصنيفات والوحدات والدروس والملفات</li>
                    @endif
                    @if($role->allows('view-users'))
                        <li>{{ $role === App\Role::Admin ? 'الدعم الفني وعرض حسابات المعلمين فقط' : 'عرض كل المستخدمين' }}</li>
                    @endif
                    @if($role->allows('manage-users'))
                        <li>تفعيل المقررات وإدارة الأجهزة للمعلمين حسب الفصل الدراسي</li>
                        <li>{{ $role === App\Role::Owner ? 'إضافة الحسابات وتعديل الأدوار وإيقاف أو حذف الحسابات باستثناء المالك' : 'إضافة وتعديل وحذف حسابات المعلمين (مع حماية حساب المالك والأدمن)' }}</li>
                    @endif
                    @if($role->allows('audit'))
                        <li>مراجعة سجل التغييرات</li>
                    @endif
                    @if($role->allows('view-finance'))
                        <li>عرض البيانات المالية والباقات والفواتير</li>
                        <li>عرض تقارير المعلمين والاشتراكات والإيرادات ونشاط الملفات</li>
                    @endif
                    @if($role->allows('manage-billing'))
                        <li>إدارة الباقات والأسعار وإيقاف الاشتراكات واستئنافها</li>
                    @endif
                    @if($role->allows('manage-messages'))
                        <li>إعداد البريد ورسائل الجوال واختبار الإرسال</li>
                    @endif
                    @if($role->allows('manage-gateways'))
                        <li>إدارة مفاتيح بوابات الدفع وتفعيلها واختيار وضع الدفع</li>
                    @endif
                    @if($role->allows('teacher'))
                        <li>الاشتراك في الباقات ودفع الفواتير ومتابعتها</li>
                    @endif
                </ul>
            </section>
        @endforeach
    </div>
</x-platform>
