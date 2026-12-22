<x-platform title="حسابي">
    <section class="mb-4 flex flex-wrap items-center justify-between gap-4 rounded-card border border-line bg-canvas p-5">
        <div class="flex min-w-0 items-center gap-3">
            <span class="grid size-12 shrink-0 place-items-center rounded-nav bg-brand-saudi-soft text-xl font-semibold text-brand-saudi">{{ mb_substr($user->name,0,1) }}</span>
            <div class="min-w-0">
                <h2 class="ds-section-title break-words">{{ $user->name }}</h2>
                <x-ui.badge variant="mint">{{ $user->role->label() }}</x-ui.badge>
            </div>
        </div>
        <x-ui.button variant="outline" :href="route('security.index')"><x-icon name="security.index"/> الأجهزة وسجل الدخول</x-ui.button>
    </section>
    <div class="grid items-start gap-4 xl:grid-cols-2">
        <form method="post" action="{{ route('account.update') }}" class="grid gap-4 rounded-card border border-line bg-canvas p-5">
            @csrf @method('PUT')
            <h2 class="ds-section-title">البيانات الشخصية</h2>
            <x-ui.input label="الاسم الكامل" name="name" maxlength="120" required autocomplete="name" :value="old('name',$user->name)"/>
            <x-ui.input label="البريد الإلكتروني" name="email" type="email" maxlength="255" dir="ltr" autocomplete="email" required :value="old('email',$user->email)"/>
            <x-ui.input label="رقم الهاتف" name="phone" type="tel" maxlength="32" dir="ltr" autocomplete="tel" placeholder="05XXXXXXXX" :required="filled($user->phone)" :value="old('phone',$user->phone)"/>
            <div class="grid gap-4 border-t border-line pt-4 sm:grid-cols-2">
                <x-ui.input label="المنطقة" name="region" maxlength="100" :value="old('region',$user->region)"/>
                <x-ui.input label="الإدارة التعليمية" name="education_department" maxlength="150" :value="old('education_department',$user->education_department)"/>
            </div>
            <x-ui.input label="المدرسة" name="school" maxlength="150" :value="old('school',$user->school)"/>
            <x-ui.input label="كلمة المرور الحالية" name="current_password" type="password" dir="ltr" autocomplete="current-password" hint="مطلوبة فقط عند تغيير البريد أو الجوال. سيُسجّل الخروج من الأجهزة الأخرى."/>
            <div><x-ui.button type="submit">حفظ البيانات</x-ui.button></div>
        </form>
        <div class="grid min-w-0 gap-4">
            <section class="rounded-card border border-line bg-canvas p-5">
                <h2 class="ds-section-title mb-4">التحقق من الحساب</h2>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="text-sm font-medium">البريد الإلكتروني</h3>
                        <bdi dir="ltr" class="text-xs text-ink-secondary break-all">{{ $user->email }}</bdi>
                    </div>
                    @if($user->hasVerifiedEmail())
                        <x-ui.badge variant="success">البريد موثّق</x-ui.badge>
                    @elseif($mailStatus==='disabled')
                        <x-ui.badge variant="neutral">إرسال البريد متوقف حاليًا</x-ui.badge>
                    @else
                        <form method="post" action="{{ route('verification.send') }}">@csrf
                            <x-ui.button type="submit" variant="outline" size="sm">إرسال رابط التحقق</x-ui.button>
                        </form>
                    @endif
                </div>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
                    <div>
                        <h3 class="text-sm font-medium">رقم الجوال</h3>
                        <bdi dir="ltr" class="text-xs text-ink-secondary">{{ $user->phone ?: 'أضف رقمك واحفظ البيانات أولًا' }}</bdi>
                    </div>
                    @if($user->phone_verified_at)
                        <x-ui.badge variant="success">الجوال موثّق</x-ui.badge>
                    @elseif($user->phone)
                        <form method="post" action="{{ route('phone.send') }}">@csrf
                            <x-ui.button type="submit" size="sm" variant="outline" :disabled="!$smsReady">إرسال رمز التحقق</x-ui.button>
                        </form>
                    @endif
                </div>
                @if(!$smsReady && !$user->phone_verified_at)
                    <p class="mt-3 text-xs text-ink-secondary">إرسال رسائل الجوال غير مهيأ حاليًا.</p>
                @endif
                @if(!$user->phone_verified_at && $user->phone_code_expires_at?->isFuture())
                    <form method="post" action="{{ route('phone.verify') }}" class="mt-4 flex items-end gap-2">
                        @csrf
                        <x-ui.input label="رمز التحقق من ستة أرقام" name="code" autocomplete="one-time-code" inputmode="numeric" maxlength="6" dir="ltr" required/>
                        <x-ui.button type="submit" class="shrink-0">تأكيد الرمز</x-ui.button>
                    </form>
                @endif
            </section>
            <form method="post" action="{{ route('password.change') }}" class="grid gap-4 rounded-card border border-line bg-canvas p-5">
                @csrf @method('PUT')
                <h2 class="ds-section-title">تغيير كلمة المرور</h2>
                <x-ui.input label="كلمة المرور الحالية" name="current_password" type="password" dir="ltr" autocomplete="current-password" required/>
                <x-new-password/>
                <div><x-ui.button type="submit">حفظ كلمة المرور</x-ui.button></div>
            </form>
        </div>
    </div>
</x-platform>
