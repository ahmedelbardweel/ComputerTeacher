@php
    [$title, $heading, $description, $action, $button] = match ($mode) {
        'forgot' => ['استعادة كلمة المرور','نسيت كلمة المرور؟','أدخل بريد حسابك لطلب رابط إعادة تعيين كلمة المرور.','password.email','إرسال رابط الاستعادة'],
        'reset' => ['إعادة تعيين كلمة المرور','كلمة مرور جديدة','أدخل بريد حسابك واختر كلمة مرور جديدة.','password.update','حفظ كلمة المرور'],
        'register' => ['إنشاء حساب معلم', 'إنشاء حساب معلم', 'أدخل بياناتك وسنفتح حسابك مباشرة بعد التسجيل.', 'register.store', 'إنشاء حساب معلم'],
        'setup' => ['إعداد المنصة', 'إنشاء حساب المالك', 'انسخ رمز الإعداد من الملف المحلي، ثم اختر بيانات دخولك.', 'setup.store', 'إنشاء الحساب وفتح اللوحة'],
        'login' => ['تسجيل الدخول', 'مرحبًا بعودتك', 'سجّل دخولك للوصول إلى حسابك في المنصة.', 'login.submit', 'تسجيل الدخول'],
    };
@endphp

<x-platform :title="$title">
    <main class="min-h-dvh flex items-center justify-center bg-surface px-4 py-6">
        <section class="w-full max-w-[470px] min-w-0 rounded-card border border-line bg-white px-6 py-8 sm:p-10">
            <div class="mx-auto max-w-md">
                <div class="flex justify-center"><a href="{{ route('home') }}"><x-mark /></a></div>
                <h1 class="text-center text-3xl font-semibold mt-6 mb-2">{{ $heading }}</h1>
                <p class="text-center text-ink-secondary mb-6">{{ $description }}</p>
                <x-errors/>
                @if(session('success'))<p role="status" class="mb-4 bg-success-soft rounded-control p-3 text-sm text-brand-saudi">{{ session('success') }}</p>@endif
                @if($mode==='forgot' && $mailStatus==='disabled')
                    <p class="mb-4 rounded-control bg-warning-soft p-3 text-sm">إرسال البريد متوقف حاليًا. تواصل مع الإدارة لاستعادة الحساب.</p>
                @elseif($mode==='forgot' && $mailStatus==='log' && app()->isLocal())
                    <p class="mb-4 rounded-control bg-warning-soft p-3 text-sm">البريد في وضع السجل المحلي. لن يصل الرابط إلى صندوق البريد حتى تتم تهيئة الإرسال.</p>
                @endif
                <form method="post" action="{{ route($action) }}" class="grid gap-5">
                    @csrf
                    @if($mode === 'setup')
                        <x-ui.input label="رمز الإعداد" type="text" name="current_password" dir="ltr" autocomplete="off" placeholder="أدخل رمز الإعداد السري" hint="أدخل رمز OWNER_SETUP_CODE (أو من storage/app/private/owner-code.txt)" required/>
                    @endif
                    @if($mode === 'reset')
                        <input type="hidden" name="token" value="{{ $token }}">
                    @endif
                    @if(in_array($mode,['register','setup']))
                        <x-ui.input label="الاسم الكامل" name="name" :value="old('name')" required maxlength="120" autocomplete="name" placeholder="مثال: أحمد محمد العتيبي" hint="اكتب اسمك الكامل كما سيظهر في حسابك."/>
                    @endif
                    <x-ui.input label="البريد الإلكتروني" type="email" name="email" :value="old('email',$email??'')" placeholder="name@example.com" autocomplete="username" maxlength="255" required dir="ltr" hint="أدخل بريدك الإلكتروني الشخصي أو التعليمي."/>
                    @if($mode === 'register')
                        <x-ui.input label="رقم الهاتف" type="tel" name="phone" :value="old('phone')" placeholder="05XXXXXXXX" autocomplete="tel" dir="ltr" maxlength="32" required hint="رقم جوال سعودي يبدأ بـ 05 للتواصل وتوثيق الحساب."/>
                    @endif
                    @if($mode === 'login')
                        <x-ui.input label="كلمة المرور" name="password" type="password" autocomplete="current-password" dir="ltr" placeholder="••••••••••••" hint="أدخل كلمة المرور الخاصة بحسابك." required/>
                        <div class="flex flex-wrap gap-2 items-center justify-between text-sm">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="remember" value="1" class="size-4 accent-brand-cobalt">
                            تذكّرني على هذا الجهاز
                        </label>
                        <a class="text-brand-saudi hover:underline" href="{{ route('password.request') }}">نسيت كلمة المرور؟</a>
                        </div>
                    @elseif($mode!=='forgot')
                        <x-new-password/>
                    @endif
                    <x-ui.button type="submit" variant="cobalt" size="lg" :disabled="$mode==='forgot' && $mailStatus==='disabled'">
                        {{ $button }} <x-icon name="arrow"/>
                    </x-ui.button>
                </form>
                @if(in_array($mode,['forgot','reset']))
                    <a class="mt-5 block text-center text-sm text-brand-saudi hover:underline" href="{{ route('login') }}">العودة لتسجيل الدخول</a>
                @elseif($mode === 'register')
                    <p class="mt-5 text-center text-ink-secondary">
                        لديك حساب بالفعل؟
                        <a class="font-medium text-brand-cobalt hover:underline" href="{{ route('login') }}">تسجيل الدخول</a>
                    </p>
                @elseif($mode === 'login' && $registrationOpen)
                    <div class="flex items-center gap-3 my-5 text-sm text-ink-secondary">
                        <span class="flex-1 border-t border-line"></span>
                        جديد على المنصة؟
                        <span class="flex-1 border-t border-line"></span>
                    </div>
                    <x-ui.button :href="route('register')" variant="outline" size="lg" full>
                        <x-icon name="account"/> إنشاء حساب معلم
                    </x-ui.button>
                @elseif($mode === 'login' && $setupAvailable)
                    <a class="block mt-5 text-center font-medium text-brand-cobalt underline" href="{{ route('setup') }}">إعداد المنصة لأول مرة</a>
                @endif
            </div>
        </section>
    </main>
</x-platform>
