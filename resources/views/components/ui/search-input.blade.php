@props([
    'placeholder' => 'ابحث...',
    'name' => 'q',
    'value' => '',
])

<div {{ $attributes->merge(['class' => 'relative flex items-center']) }}>
    <input
        type="search"
        name="{{ $name }}"
        value="{{ $value }}"
        placeholder="{{ $placeholder }}"
        data-search-input
        class="ds-focus h-9 w-full rounded-control border border-line bg-surface ps-3 pe-10 text-xs text-ink placeholder:text-ink-muted transition focus:border-brand-saudi focus:bg-canvas"
    >
    <button
        type="submit"
        aria-label="{{ $placeholder }}"
        class="ds-focus absolute end-1 inline-flex h-7 w-7 items-center justify-center rounded-[5px] bg-brand-saudi text-white transition hover:bg-brand-saudi-hover cursor-pointer"
    >
        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-3.5-3.5" />
        </svg>
    </button>
</div>
