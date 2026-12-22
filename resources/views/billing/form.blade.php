<x-platform :title="$plan->exists ? 'تعديل الباقة' : 'إضافة باقة جديدة'">
    <div class="mb-4">
        <a href="{{ route('plans.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-saudi hover:underline">
            <span class="rotate-180"><x-icon name="arrow"/></span> العودة إلى الباقات والأسعار
        </a>
    </div>

    <form class="max-w-5xl grid gap-4 lg:grid-cols-12 items-start" method="post" action="{{ $plan->exists ? route('plans.update',$plan) : route('plans.store') }}">
        @csrf
        @if($plan->exists) @method('PUT') @endif

        <div class="lg:col-span-8 space-y-4">
            <section class="rounded-card border border-line bg-canvas p-5 space-y-4">
                <div class="border-b border-line pb-3">
                    <h2 class="ds-section-title">بيانات الباقة الأساسية</h2>
                    <p class="mt-0.5 text-xs text-ink-muted">أدخل اسم الباقة وسعرها ومدة الصلاحية وعدد الأجهزة المسموح بها للمعلم.</p>
                </div>

                <x-ui.input
                    name="name"
                    label="اسم الباقة"
                    :value="old('name',$plan->name)"
                    maxlength="120"
                    required
                    placeholder="مثال: باقة معلم التقنية الرقمية — الفصل الأول"
                    hint="اسم واضح ومختصر يظهر للمعلمين في صفحة الباقات والفواتير."
                    data-preview-input="name"
                />

                <div>
                    <label for="plan-description" class="mb-1 block text-xs font-medium text-ink-secondary">وصف مختصر (اختياري)</label>
                    <textarea
                        id="plan-description"
                        class="block w-full ds-focus rounded-control border border-line bg-canvas p-3 text-sm text-ink placeholder:text-ink-muted focus:border-brand-saudi"
                        name="description"
                        rows="3"
                        maxlength="1000"
                        placeholder="مثال: تشمل جميع عروض البوربوينت، أوراق العمل، وخطط التحضير لمقرر تقنية رقمية 1."
                        data-preview-input="description"
                    >{{ old('description',$plan->description) }}</textarea>
                    <p class="mt-1 text-xs text-ink-muted">اشرح أبرز مميزات الباقة وما سيحصل عليه المعلم عند الاشتراك (حد أقصى 1000 حرف).</p>
                </div>

                <div class="grid sm:grid-cols-3 gap-3.5">
                    <x-ui.input
                        label="السعر بالريال السعودي"
                        name="price"
                        type="number"
                        step="0.01"
                        min="1"
                        max="999999.99"
                        dir="ltr"
                        required
                        :value="old('price',$plan->exists?$plan->price():'')"
                        placeholder="مثال: 99.00"
                        hint="سعر الدفعة الواحدة بالريال (مثال: 79 أو 149.50)."
                        data-preview-input="price"
                    />
                    <x-ui.input
                        label="المدة بالأيام"
                        name="days"
                        type="number"
                        min="1"
                        max="366"
                        required
                        :value="old('days',$plan->days??30)"
                        placeholder="مثال: 90"
                        hint="عدد أيام صلاحية الاشتراك (من 1 إلى 366 يومًا)."
                        data-preview-input="days"
                    />
                    <x-ui.input
                        label="حد الأجهزة لكل اشتراك"
                        name="device_limit"
                        type="number"
                        min="1"
                        max="50"
                        required
                        :value="old('device_limit',$plan->device_limit??4)"
                        placeholder="مثال: 4"
                        hint="أقصى عدد أجهزة يمكن للمعلم فتح حسابه منها."
                        data-preview-input="devices"
                    />
                </div>

                <div class="rounded-control border border-line bg-surface p-3">
                    <input type="hidden" name="is_active" value="0">
                    <label class="flex gap-2.5 items-center cursor-pointer text-sm font-medium text-ink">
                        <input type="checkbox" name="is_active" value="1" class="size-4 accent-brand-saudi" @checked(old('is_active',$plan->is_active))>
                        نشر الباقة وإتاحتها للمعلمين
                    </label>
                    <p class="mt-1 ps-6 text-xs text-ink-muted">عند إيقاف النشر تبقى الباقة كمسودة للإدارة فقط دون التأثير على المشتركين الحاليين.</p>
                </div>
            </section>

            <section class="rounded-card border border-line bg-canvas p-5">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-3">
                    <div>
                        <h2 class="ds-section-title">المقررات المشمولة</h2>
                        <p class="mt-0.5 text-xs text-ink-muted">ينتهي الاشتراك بانتهاء المدة أو أقرب فصل دراسي من الفصول المختارة، أيهما أسبق.</p>
                    </div>
                    @if($offerings->isNotEmpty())
                        <input type="search" data-offering-search placeholder="ابحث في المقررات..." aria-label="ابحث في المقررات" class="ds-focus h-8 w-full sm:w-52 rounded-control border border-line bg-surface px-3 text-xs focus:border-brand-saudi focus:bg-canvas">
                    @endif
                </div>

                @php($selected = (array)old('offerings',session()->hasOldInput()?[]:$plan->offerings->modelKeys()))
                <div class="mt-3 max-h-72 overflow-y-auto grid sm:grid-cols-2 gap-2">
                    @forelse($offerings as $item)
                        <label data-offering-item="{{ mb_strtolower($item->label()) }}" class="flex items-start gap-2.5 rounded-control border border-line p-2.5 text-xs cursor-pointer transition hover:border-brand-saudi has-checked:border-brand-saudi has-checked:bg-brand-saudi-soft">
                            <input class="mt-0.5 size-4 shrink-0 accent-brand-saudi" type="checkbox" name="offerings[]" value="{{ $item->id }}" @checked(in_array($item->id,$selected))>
                            <span class="min-w-0 flex-1 leading-5">
                                <span class="block font-medium text-ink">{{ $item->label() }}</span>
                                @unless($item->available())
                                    <x-ui.badge variant="neutral" class="mt-1">غير متاح الآن</x-ui.badge>
                                @endunless
                            </span>
                        </label>
                    @empty
                        <div class="sm:col-span-2 rounded-control border border-line bg-surface p-4 text-center text-xs">
                            <a class="font-semibold text-brand-saudi hover:underline" href="{{ route('academics') }}">أضف مقررًا مرتبطًا بفصل دراسي أولًا في الهيكل الدراسي ←</a>
                        </div>
                    @endforelse
                </div>
            </section>

            <div class="flex gap-2.5">
                <x-ui.button type="submit" variant="saudi" :disabled="$offerings->isEmpty()">حفظ الباقة</x-ui.button>
                <x-ui.button variant="outline" :href="route('plans.index')">رجوع</x-ui.button>
            </div>
        </div>

        {{-- Live Plan Card Preview (Right/End Sticky Column) --}}
        <aside class="lg:col-span-4 lg:sticky lg:top-16 rounded-card border border-line bg-canvas overflow-hidden">
            <div class="h-1 w-full bg-brand-saudi"></div>
            <div class="p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-ink-muted">معاينة بطاقة الباقة</span>
                    <x-ui.badge variant="mint">معاينة مباشرة</x-ui.badge>
                </div>
                <h3 data-preview-target="name" class="text-base font-bold text-ink break-words">{{ old('name',$plan->name) ?: 'اسم الباقة يظهر هنا' }}</h3>
                <p data-preview-target="description" class="text-xs text-ink-secondary leading-5 break-words">{{ old('description',$plan->description) ?: 'الوصف المختصر للباقة يظهر هنا للمعلمين.' }}</p>
                <div class="rounded-control border border-line bg-surface p-3">
                    <div class="flex items-baseline justify-between">
                        <div>
                            <strong data-preview-target="price" class="text-2xl font-bold text-brand-saudi tabular-nums" dir="ltr">{{ old('price',$plan->exists?$plan->price():'0.00') ?: '0.00' }}</strong>
                            <span class="text-xs font-semibold text-ink-secondary">ر.س</span>
                        </div>
                        <x-ui.badge variant="saudi">دفعة واحدة</x-ui.badge>
                    </div>
                    <div class="mt-2 flex items-center justify-between border-t border-line pt-2 text-xs text-ink-secondary">
                        <span>المدة: <strong data-preview-target="days">{{ old('days',$plan->days??30) }}</strong> يوم</span>
                        <span>الأجهزة: <strong data-preview-target="devices">{{ old('device_limit',$plan->device_limit??4) }}</strong></span>
                    </div>
                </div>
            </div>
        </aside>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const bindPreview = (key, fallback) => {
                const input = document.querySelector(`[data-preview-input="${key}"]`);
                const target = document.querySelector(`[data-preview-target="${key}"]`);
                if (!input || !target) return;
                input.addEventListener('input', () => {
                    target.textContent = input.value.trim() || fallback;
                });
            };
            bindPreview('name', 'اسم الباقة يظهر هنا');
            bindPreview('description', 'الوصف المختصر للباقة يظهر هنا للمعلمين.');
            bindPreview('price', '0.00');
            bindPreview('days', '30');
            bindPreview('devices', '4');

            const offeringSearch = document.querySelector('[data-offering-search]');
            const offeringItems = document.querySelectorAll('[data-offering-item]');
            offeringSearch?.addEventListener('input', () => {
                const q = offeringSearch.value.trim().toLowerCase();
                offeringItems.forEach((item) => {
                    item.classList.toggle('hidden', q !== '' && !item.dataset.offeringItem.includes(q));
                });
            });
        });
    </script>
</x-platform>
