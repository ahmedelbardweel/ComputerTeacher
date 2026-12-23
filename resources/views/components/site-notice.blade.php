@props(['site'])
@php
    $showBanner = ! empty($site['banner_enabled']) && filled($site['banner_text'] ?? null);
    $showPopup = ! empty($site['popup_enabled']) && filled($site['popup_body'] ?? null);
    $popupKey = $showPopup ? 'site_popup_' . md5(($site['popup_title'] ?? '') . '|' . ($site['popup_body'] ?? '')) : null;
@endphp

@if($showBanner)
    <div class="print:hidden border-b border-brand-saudi-deep/30 bg-brand-saudi px-4 py-2 text-center text-xs font-medium text-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-center gap-2">
            <span>{{ $site['banner_text'] }}</span>
            @if(filled($site['banner_url'] ?? null))
                <a href="{{ $site['banner_url'] }}" class="underline font-bold hover:text-white/85">التفاصيل ←</a>
            @endif
        </div>
    </div>
@endif

@if($showPopup)
    <div
        id="site-notice-popup"
        data-popup-key="{{ $popupKey }}"
        class="print:hidden fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4 backdrop-blur-xs"
        role="dialog"
        aria-modal="true"
        aria-labelledby="site-notice-popup-title"
    >
        <div class="w-full max-w-md overflow-hidden rounded-card border border-line bg-canvas shadow-lg">
            <div class="p-5">
                <div class="flex items-start justify-between gap-3">
                    <h2 id="site-notice-popup-title" class="text-base font-bold text-ink">
                        {{ filled($site['popup_title'] ?? null) ? $site['popup_title'] : 'تنبيه هام من المنصة' }}
                    </h2>
                    <button type="button" data-close-popup aria-label="إغلاق" class="ds-focus cursor-pointer rounded-control border border-line bg-surface px-2 py-0.5 text-xs text-ink-secondary hover:border-line-strong">✕</button>
                </div>
                <p class="mt-3 whitespace-pre-line text-sm leading-7 text-ink-secondary break-words">{{ $site['popup_body'] }}</p>
                <div class="mt-5 flex justify-end">
                    <x-ui.button type="button" variant="saudi" size="sm" data-close-popup>حسنًا، فهمت</x-ui.button>
                </div>
            </div>
        </div>
    </div>
    <script>
        (function () {
            const box = document.getElementById('site-notice-popup');
            if (!box) return;
            const key = box.dataset.popupKey;
            if (!sessionStorage.getItem(key)) {
                box.classList.remove('hidden');
                box.classList.add('flex');
            }
            box.querySelectorAll('[data-close-popup]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    sessionStorage.setItem(key, '1');
                    box.classList.add('hidden');
                    box.classList.remove('flex');
                });
            });
        })();
    </script>
@endif
