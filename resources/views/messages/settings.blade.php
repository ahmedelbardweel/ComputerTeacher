<x-platform title="إعدادات البريد ورسائل الجوال">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm leading-6 text-ink-secondary">اختبر بيانات كل خدمة قبل تفعيلها. يبدأ استخدامها في رسائل الحساب بعد حفظ الإعدادات.</p>
        <x-ui.button variant="outline" :href="route('admin')">نظرة عامة</x-ui.button>
    </div>
    <div class="grid gap-4 xl:grid-cols-2">
        @foreach($cards as $key=>$card)
            @php($mail = $key==='brevo')
            <form method="post" action="{{ route('messages.update',$key) }}" class="flex min-w-0 flex-col gap-4 rounded-card border border-line bg-canvas p-4 sm:p-5">
                @csrf
                @method('PUT')
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line pb-4">
                    <div class="flex items-center gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-nav border border-brand-saudi-border bg-brand-saudi-soft text-brand-saudi">
                            <x-icon :name="$mail?'messages.index':'sms'"/>
                        </span>
                        <div>
                            <h2 class="ds-section-title">{{ $card['label'] }}</h2>
                            <span class="text-xs text-ink-secondary">{{ $mail?'Brevo · SMTP':'تقنيات · Taqnyat SMS' }}</span>
                        </div>
                    </div>
                    <x-ui.badge :variant="$card['enabled']?'success':'neutral'">{{ $card['enabled']?'مفعّلة':($card['saved']?'متوقفة':'غير مهيأة') }}</x-ui.badge>
                </div>
                <p class="text-xs leading-6 text-ink-secondary">
                    {{ $mail?'لإرسال روابط استعادة كلمة المرور وتأكيد البريد الإلكتروني.':'لإرسال رموز التحقق إلى أرقام الجوال المسجّلة.' }}
                </p>
                @if($mail)
                    <x-ui.input name="login" label="بريد تسجيل الدخول إلى SMTP" type="email" dir="ltr" maxlength="255"
                        autocomplete="off" placeholder="username@smtp-brevo.com" :value="$card['login']" hint="اسم مستخدم SMTP الموجود في صفحة SMTP & API داخل حساب Brevo."/>
                    <x-ui.input name="sender_email" label="بريد المرسل المعتمد" type="email" dir="ltr" maxlength="255"
                        autocomplete="off" placeholder="no-reply@yourdomain.com" :value="$card['sender_email']" hint="يجب أن يكون بريدًا موثّقًا ومفعّلًا ضمن قائمة المرسلين في Brevo."/>
                @endif
                <x-ui.input name="sender_name" :label="$mail?'اسم المرسل الظاهر في البريد':'اسم المرسل المعتمد في تقنيات'"
                    maxlength="100" autocomplete="off" :value="$card['sender_name']"
                    :placeholder="$mail?'مثال: معلم الحاسب':'مثال: MoalemCS'"
                    :hint="$mail?'الاسم الذي يراه المعلم كمرسل في صندوق الوارد.':'يجب مطابقة اسم المرسل المعتمد حرفيًا في حساب تقنيات.'"/>
                <div>
                    <div class="mb-1 flex flex-wrap items-center justify-between gap-1">
                        <label class="text-xs font-medium text-ink-secondary" for="{{ $key }}-secret">{{ $mail?'مفتاح SMTP':'رمز الوصول (Bearer Token)' }}</label>
                        <x-ui.badge :variant="$card['saved']?'mint':'neutral'">{{ $card['saved']?'محفوظ':'غير مضاف' }}</x-ui.badge>
                    </div>
                    <x-ui.input id="{{ $key }}-secret" name="secret" type="password" dir="ltr" maxlength="1024" autocomplete="new-password" spellcheck="false"
                        :hint="$card['saved']?'اترك الحقل فارغًا للاحتفاظ بالمفتاح المحفوظ.':($mail?'استخدم مفتاح SMTP من Brevo.':'أدخل الرمز فقط دون كلمة Bearer.')"/>
                </div>
                <div class="rounded-control border border-line bg-surface px-3 py-2 text-xs leading-6 text-ink-secondary">
                    @if($mail)
                        <p>الخادم <bdi>smtp-relay.brevo.com</bdi> · المنفذ <bdi>587</bdi> · اتصال مشفّر</p>
                        <a href="https://app.brevo.com/settings/keys/smtp" target="_blank" rel="noopener noreferrer" class="text-brand-saudi hover:underline">فتح إعدادات SMTP في Brevo ↗</a>
                    @else
                        <p>تأكد من اعتماد اسم المرسل والسماح لعنوان خادم الموقع في حساب تقنيات.</p>
                        <a href="https://portal.taqnyat.sa/" target="_blank" rel="noopener noreferrer" class="text-brand-saudi hover:underline">فتح لوحة تقنيات ↗</a>
                    @endif
                </div>
                <div class="mt-auto flex flex-wrap items-center justify-between gap-3">
                    <input type="hidden" name="enabled" value="0">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-medium">
                        <input type="checkbox" name="enabled" value="1" class="size-4 accent-brand-saudi" @checked($card['enabled'])>
                        {{ $mail?'تفعيل البريد':'تفعيل رسائل الجوال' }}
                    </label>
                    <x-ui.button type="submit">{{ $mail?'حفظ إعدادات البريد':'حفظ إعدادات الجوال' }}</x-ui.button>
                </div>
                <div class="space-y-3 border-t border-line pt-4">
                    <h3 class="font-semibold text-sm">اختبار الإرسال</h3>
                    <div class="flex flex-wrap items-end gap-2">
                        <div class="min-w-0 grow basis-52">
                            <x-ui.input name="recipient" :label="$mail?'بريد استقبال الاختبار':'جوال استقبال الاختبار'" dir="ltr" autocomplete="off"
                                :inputmode="$mail?'email':'tel'" :placeholder="$mail?'name@example.com':'05XXXXXXXX'"
                                :value="$mail?auth()->user()->email:auth()->user()->phone"/>
                        </div>
                        <x-ui.button type="button" variant="outline" data-send-test="{{ $key }}" data-test-url="{{ route('messages.test',$key,false) }}"
                            aria-controls="result-{{ $key }}">{{ $mail?'إرسال بريد تجريبي':'إرسال رسالة تجريبية' }}</x-ui.button>
                    </div>
                    <p class="text-xs leading-5 text-ink-secondary">{{ $mail?'يُرسل بريدًا فعليًا إلى العنوان المحدد دون حفظ التغييرات.':'تُرسل رسالة فعلية إلى الرقم المحدد وقد تُخصم تكلفتها من رصيد تقنيات.' }}</p>
                    <div id="result-{{ $key }}" role="status" aria-live="polite" aria-atomic="true" hidden
                        class="rounded-control border border-line bg-surface px-3 py-2 text-xs leading-6 text-ink-secondary data-[state=success]:border-brand-saudi-border data-[state=success]:bg-success-soft data-[state=success]:text-brand-saudi data-[state=error]:border-red-200 data-[state=error]:bg-danger-soft data-[state=error]:text-danger"></div>
                </div>
            </form>
        @endforeach
    </div>
    <p class="mt-4 flex items-start gap-2 text-xs leading-6 text-ink-secondary">
        <span class="shrink-0 text-brand-saudi"><x-icon name="lock"/></span>
        تُحفظ المفاتيح مشفّرة ولا تظهر مجددًا. يستخدم الاختبار البيانات المدخلة أو المفتاح المحفوظ إذا كان الحقل فارغًا. لا يغيّر الاختبار حالة توثيق الحساب.
    </p>
</x-platform>
