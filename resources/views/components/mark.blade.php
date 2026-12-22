@props(['size' => 'md'])

@php
    $imgHeight = match ($size) {
        'sm' => 'h-7',
        'lg' => 'h-11',
        default => 'h-9',
    };
@endphp

<div {{ $attributes->merge(['class' => 'flex items-center gap-2.5 text-lg font-bold whitespace-nowrap tracking-tight']) }}>
    <img src="{{ asset('images/logo.png') }}" alt="معلم الحاسب" class="{{ $imgHeight }} w-auto shrink-0 object-contain">
    <span><span class="text-brand-saudi">معلم</span> <span class="text-ink">الحاسب</span></span>
</div>
