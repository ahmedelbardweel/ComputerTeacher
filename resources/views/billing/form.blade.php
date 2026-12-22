<x-platform :title="$plan->exists?'تعديل الباقة':'إضافة باقة'">
    <form class="max-w-4xl space-y-5" method="post" action="{{ $plan->exists ? route('plans.update',$plan) : route('plans.store') }}">
        @csrf
        @if($plan->exists) @method('PUT') @endif
        <section class="rounded-card bg-white p-6 space-y-5">
            <x-ui.input name="name" label="اسم الباقة" :value="old('name',$plan->name)" maxlength="120" required/>
            <label class="block text-sm text-ink-secondary">وصف مختصر (اختياري)
                <textarea class="block w-full ds-focus rounded-control border border-line mt-2 p-3 text-ink" name="description" rows="3" maxlength="1000">{{ old('description',$plan->description) }}</textarea>
            </label>
            <div class="grid sm:grid-cols-3 gap-4">
                <x-ui.input label="حد الأجهزة لكل اشتراك" name="device_limit" type="number" min="1" max="50" required :value="old('device_limit',$plan->device_limit??4)"/>
                <x-ui.input label="السعر بالريال السعودي" name="price" type="number" step="0.01" min="1" max="999999.99" dir="ltr" required :value="old('price',$plan->exists?$plan->price():'')"/>
                <x-ui.input label="المدة بالأيام" name="days" type="number" min="1" max="366" required :value="old('days',$plan->days??30)"/>
            </div>
            <input type="hidden" name="is_active" value="0">
            <label class="flex gap-3 items-center cursor-pointer"><input type="checkbox" name="is_active" value="1" class="size-4 accent-brand-cobalt" @checked(old('is_active',$plan->is_active))>نشر الباقة للمعلمين</label>
        </section>
        <section class="rounded-card bg-white p-6">
            <h2 class="ds-section-title">المقررات المشمولة</h2>
            <p class="mt-2 mb-4 text-sm text-ink-secondary">ينتهي الاشتراك بانتهاء المدة أو أقرب فصل دراسي من الفصول المختارة، أيهما أسبق. تحتفظ الفواتير السابقة بالمقررات والسعر الأصليين.</p>
            @php($selected = (array)old('offerings',session()->hasOldInput()?[]:$plan->offerings->modelKeys()))
            <div class="max-h-80 overflow-y-auto divide-y divide-line">
                @forelse($offerings as $item)
                    <label class="py-3 flex items-center gap-3 text-sm cursor-pointer">
                        <input class="size-4 shrink-0 accent-brand-cobalt" type="checkbox" name="offerings[]" value="{{ $item->id }}" @checked(in_array($item->id,$selected))>
                        <span>{{ $item->label() }}</span>
                        @unless($item->available())<x-ui.badge variant="neutral">غير متاح الآن</x-ui.badge>@endunless
                    </label>
                @empty
                    <a class="text-brand-cobalt" href="{{ route('academics') }}">أضف مقررًا مرتبطًا بفصل دراسي أولًا</a>
                @endforelse
            </div>
        </section>
        <div class="flex gap-3">
            <x-ui.button type="submit" :disabled="$offerings->isEmpty()">حفظ الباقة</x-ui.button>
            <x-ui.button variant="outline" :href="route('plans.index')">رجوع</x-ui.button>
        </div>
    </form>
</x-platform>
