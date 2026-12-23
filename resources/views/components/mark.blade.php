@props(['size' => 'md'])

@php
    $site=App\Services\SiteOptions::get();
    $imgHeight = match ($size) {
        'sm' => 'h-7',
        'lg' => 'h-11',
        default => 'h-9',
    };
@endphp

<div {{ $attributes->merge(['class' => 'flex items-center gap-2.5 text-lg font-bold whitespace-nowrap tracking-tight']) }}>
    <img src="{{ $site['logo']?route('site.logo'):asset('images/logo.png') }}" alt="{{ $site['name'] }}" class="{{ $imgHeight }} w-auto shrink-0 object-contain">
    <span class="text-brand-saudi">{{ $site['name'] }}</span>
</div>
