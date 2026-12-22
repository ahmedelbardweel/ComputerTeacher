<div>
    <label class="block text-xs font-medium text-ink-secondary mb-1" for="ticket-body">{{ $opening?'تفاصيل الطلب':'رد جديد' }}</label>
    <textarea id="ticket-body" name="body" required maxlength="5000" rows="{{ $opening?6:4 }}" dir="auto" class="ds-focus w-full resize-y min-h-24 rounded-control border border-line bg-canvas p-3 text-sm leading-6" placeholder="{{ $opening?'اشرح طلبك هنا…':'اكتب ردّك هنا…' }}">{{ old('body') }}</textarea>
    <p class="mt-1 text-xs text-ink-secondary">تجنّب مشاركة كلمة المرور أو رموز التحقق أو بيانات البطاقة.</p>
</div>
<div>
    <label class="inline-flex items-center gap-1 text-sm font-medium mb-2" for="attachments"><x-icon name="attachment"/> المرفقات <span class="text-xs text-ink-secondary">(اختياري)</span></label>
    <input type="file" id="attachments" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png,.webp" aria-describedby="attachment-info"
        class="block w-full text-xs text-ink-secondary file:cursor-pointer file:bg-brand-saudi-soft file:text-brand-saudi file:rounded-control file:border file:border-brand-saudi-border file:py-2 file:px-3 file:me-2 ds-focus">
    <p id="attachment-info" class="mt-2 text-xs leading-5 text-ink-secondary">حتى 3 ملفات بصيغة PDF أو JPG أو PNG أو WEBP. الحد الأقصى 5 ميجابايت لكل ملف.</p>
</div>
<div class="flex flex-wrap gap-2 items-center">
    <x-ui.button type="submit">{{ $opening?'إرسال التذكرة':'إرسال الرد' }} <x-icon name="arrow"/></x-ui.button>
    <x-ui.button variant="outline" :href="route($base.'index')">{{ $opening?'إلغاء':'كل التذاكر' }}</x-ui.button>
</div>
