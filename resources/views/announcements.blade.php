<x-platform :title="isset($messages) ? 'رسائل الزوار' : 'رسائل وإشعارات المشتركين'">
    @isset($messages)
        <div class="flex flex-wrap gap-3 mb-4 justify-between items-center">
            <h2 class="ds-section-title">طلبات التواصل من الزوار</h2>
            <x-ui.button variant="outline" size="sm" :href="route('admin.support.index')">تذاكر المعلمين</x-ui.button>
        </div>
        <div class="bg-canvas rounded-card border border-line px-5 divide-y divide-line">
            @forelse($messages as $message)
                <article class="py-5">
                    <h3 class="font-semibold">{{ $message->name }}</h3>
                    <p class="text-xs text-ink-secondary mt-1"><bdi>{{ $message->created_at }}</bdi> · <bdi>{{ $message->email }}</bdi></p>
                    <p class="my-4 text-sm whitespace-pre-line leading-7 break-words">{{ $message->body }}</p>
                    <div class="flex gap-3 items-center">
                        <x-ui.button variant="outline" size="sm" :href="'mailto:'.$message->email">رد بالبريد</x-ui.button>
                        @if($message->handled_at)
                            <x-ui.badge variant="mint">تمت المعالجة</x-ui.badge>
                        @else
                            <form method="post" action="{{ route('inbox.handled',$message->id) }}">@csrf @method('PUT')<x-ui.button size="sm" type="submit">تحديد كمعالجة</x-ui.button></form>
                        @endif
                    </div>
                </article>
            @empty
                <p class="text-center py-12 text-sm text-ink-secondary">لم تصل رسائل من الزوار بعد.</p>
            @endforelse
            <x-pages :items="$messages"/>
        </div>
    @else
        @php
            $preselected = (array) old('teachers', ! empty($selectedTeacher) ? [$selectedTeacher] : []);
        @endphp
        <div class="grid lg:grid-cols-2 gap-4 items-start">
            {{-- 1. Direct / Broadcast In-App Message --}}
            <form action="{{ route('announcements.send') }}" method="post" data-turbo="false" class="bg-canvas border border-line rounded-card p-5 space-y-4">
                @csrf
                <div>
                    <h2 class="ds-section-title">إرسال رسالة داخل الحساب</h2>
                    <p class="mt-0.5 text-xs text-ink-muted">أرسل إشعارًا جماعيًا لجميع المعلمين أو رسالة خاصة لمعلم محدد.</p>
                </div>
                <x-ui.input name="title" label="عنوان الرسالة" required maxlength="120" :value="old('title')" placeholder="مثال: إضافة ملفات الفصل الدراسي الثاني" hint="عنوان مختصر وواضح يظهر في قائمة إشعارات المعلمين."/>
                <label class="block text-xs font-medium text-ink-secondary">نص الرسالة
                    <textarea placeholder="اكتب تفاصيل الرسالة أو التنبيه للمعلمين هنا..." class="ds-focus mt-1.5 p-3 text-sm w-full rounded-control border border-line text-ink placeholder:text-ink-muted" required maxlength="2500" name="body" rows="5">{{ old('body') }}</textarea>
                </label>
                <fieldset class="flex gap-4 flex-wrap text-sm">
                    <label class="flex items-center gap-1.5 cursor-pointer"><input type="radio" class="accent-brand-saudi" name="audience" value="selected" @checked(old('audience', 'selected') === 'selected')> معلمون محددون (رسالة خاصة)</label>
                    <label class="flex items-center gap-1.5 cursor-pointer"><input type="radio" class="accent-brand-saudi" name="audience" value="all" @checked(old('audience') === 'all')> كل المعلمين النشطين ({{ $teachers->count() }})</label>
                </fieldset>
                <div class="announcement-list max-h-56 overflow-y-auto divide-y divide-line rounded-control border border-line px-3">
                    @forelse($teachers as $teacher)
                        <label class="flex gap-2 items-center py-2 text-xs cursor-pointer">
                            <input type="checkbox" class="accent-brand-saudi" name="teachers[]" value="{{ $teacher->id }}" @checked(in_array($teacher->id, $preselected))>
                            <span class="font-medium text-ink">{{ $teacher->name }}</span>
                            <bdi class="text-ink-muted ms-auto">{{ $teacher->email }}</bdi>
                        </label>
                    @empty
                        <p class="py-3 text-xs text-ink-muted">لا يوجد معلمون نشطون.</p>
                    @endforelse
                </div>
                <x-ui.button type="submit" :disabled="$teachers->isEmpty()">إرسال الإشعار</x-ui.button>
            </form>

            <div class="space-y-4">
                {{-- 2. Top Announcement Bar & Popup Settings --}}
                <form action="{{ route('announcements.notice') }}" method="post" data-turbo="false" class="bg-canvas border border-line rounded-card p-5 space-y-4">
                    @csrf @method('PUT')
                    <div>
                        <h2 class="ds-section-title">شريط الإعلان العلوي والرسالة المنبثقة</h2>
                        <p class="mt-0.5 text-xs text-ink-muted">تظهر للزوار والمشتركين أعلى الموقع أو كرسالة منبثقة فورية عند الدخول.</p>
                    </div>

                    <div class="space-y-3 rounded-control border border-line bg-surface p-3.5">
                        <label class="flex items-center gap-2 text-sm font-semibold text-ink cursor-pointer">
                            <input type="checkbox" class="size-4 accent-brand-saudi" name="banner_enabled" value="1" @checked(old('banner_enabled', $site['banner_enabled'] ?? false))>
                            تفعيل شريط الإعلان العلوي
                        </label>
                        <x-ui.input name="banner_text" label="نص الشريط العلوي" maxlength="240" :value="old('banner_text', $site['banner_text'] ?? '')" placeholder="مثال: تم رفع اختبارات الفترة الثانية لجميع المقررات — تصفّحها الآن" hint="يظهر في أعلى صفحات الموقع بلون بارز."/>
                        <x-ui.input name="banner_url" type="url" dir="ltr" label="رابط اختياري داخل الشريط" maxlength="300" :value="old('banner_url', $site['banner_url'] ?? '')" placeholder="https://..." hint="اتركه فارغًا إن لم ترغب بإضافة رابط."/>
                    </div>

                    <div class="space-y-3 rounded-control border border-line bg-surface p-3.5">
                        <label class="flex items-center gap-2 text-sm font-semibold text-ink cursor-pointer">
                            <input type="checkbox" class="size-4 accent-brand-saudi" name="popup_enabled" value="1" @checked(old('popup_enabled', $site['popup_enabled'] ?? false))>
                            تفعيل الرسالة المنبثقة (Popup)
                        </label>
                        <x-ui.input name="popup_title" label="عنوان الرسالة المنبثقة" maxlength="120" :value="old('popup_title', $site['popup_title'] ?? '')" placeholder="مثال: تحديث مهم لمشتركي الفصل الثاني" hint="عنوان يظهر في أعلى النافذة المنبثقة."/>
                        <label class="block text-xs font-medium text-ink-secondary">نص الرسالة المنبثقة
                            <textarea name="popup_body" rows="3" maxlength="1200" placeholder="اكتب التنبيه الذي سيظهر في النافذة المنبثقة عند فتح المنصة..." class="ds-focus mt-1.5 block w-full rounded-control border border-line bg-canvas p-3 text-sm text-ink placeholder:text-ink-muted">{{ old('popup_body', $site['popup_body'] ?? '') }}</textarea>
                        </label>
                    </div>

                    <x-ui.button type="submit" variant="saudi">حفظ إعدادات الإعلان والرسالة المنبثقة</x-ui.button>
                </form>

                {{-- 3. Sent History --}}
                <section class="rounded-card p-5 border border-line bg-canvas">
                    <h2 class="ds-section-title mb-3">سجل الرسائل المرسلة</h2>
                    @forelse($history as $entry)
                        <details class="border-t border-line py-3 text-sm">
                            <summary class="cursor-pointer font-medium">{{ $entry->title }} · <span class="text-xs text-ink-muted">{{ $entry->recipients }} مستلم</span></summary>
                            <p class="my-2 text-ink-secondary text-xs">{{ $entry->created_at }}</p>
                            <p class="whitespace-pre-line break-words text-xs leading-6 text-ink-secondary">{{ $entry->body }}</p>
                        </details>
                    @empty
                        <p class="py-6 text-sm text-ink-secondary">لم تُرسل رسائل بعد.</p>
                    @endforelse
                    <x-pages :items="$history"/>
                </section>
            </div>
        </div>
    @endisset
</x-platform>
