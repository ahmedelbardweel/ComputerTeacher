<x-platform title="النسخ الاحتياطي والاستعادة">
    <section class="p-5 rounded-card border border-line bg-canvas mb-4">
        <h2 class="ds-section-title">نسخة مشفّرة على الخادم</h2>
        <p class="mt-2 mb-4 text-sm leading-7 text-ink-secondary">تشمل بيانات المنصة ومرفقاتها وشعارها. لا تشمل ملفات البيئة وجلسات الدخول. تتطلب الاستعادة مفتاح التطبيق نفسه. احفظ نسخة مستقلة من مجلد النسخ ومفتاح التطبيق في مكانين آمنين.</p>
        <div class="flex gap-2 flex-wrap">
            <form action="{{ route('backups.store') }}" method="post" data-turbo="false">@csrf<x-ui.button type="submit">إنشاء نسخة الآن</x-ui.button></form>
            <x-ui.button variant="outline" :href="route('site.settings')">إعدادات الصيانة</x-ui.button>
        </div>
    </section>
    <section class="p-5 bg-canvas rounded-card border border-line">
        <h2 class="ds-section-title mb-2">النسخ المحفوظة</h2>
        @unless($maintenance)<p class="text-xs text-ink-secondary mb-4">فعّل وضع الصيانة لعرض خيارات الاستعادة.</p>@endunless
        @forelse($copies as $copy)
            <div class="border-t border-line py-4">
                <div class="flex flex-wrap gap-3 items-center text-sm">
                    <bdi>{{ $copy['date'] }}</bdi><x-ui.badge variant="neutral">{{ $copy['reason'] }}</x-ui.badge><span>{{ $copy['files'] }} ملف</span>
                </div>
                @if($maintenance)
                    <details class="mt-3 text-sm">
                        <summary class="cursor-pointer text-danger">استعادة هذه النسخة</summary>
                        <form method="post" data-turbo="false" class="space-y-3 mt-3" action="{{ route('backups.restore',$copy['id']) }}">
                            @csrf
                            <p class="leading-7">تُحفظ نسخة أمان أولًا. تُستبدل بيانات المنصة، بما فيها الحسابات والفواتير، وتُنهى الجلسات. تبقى الصيانة مفعّلة. راجع عمليات الدفع اللاحقة مع البوابة قبل فتح الموقع.</p>
                            <x-ui.input label="كلمة مرور المالك الحالية" name="current_password" type="password" dir="ltr" autocomplete="current-password" placeholder="••••••••••••" hint="أدخل كلمة مرور حساب المالك لتأكيد عملية الاستعادة." required/>
                            <label class="block"><input type="checkbox" name="confirm" value="1" required> أوافق على استبدال البيانات الحالية بهذه النسخة.</label>
                            <x-ui.button type="submit" variant="outline">استعادة النسخة وتسجيل الخروج</x-ui.button>
                        </form>
                    </details>
                @endif
            </div>
        @empty<p class="text-sm text-ink-secondary mt-5">لم تُنشأ نسخة بعد.</p>@endforelse
    </section>
</x-platform>
