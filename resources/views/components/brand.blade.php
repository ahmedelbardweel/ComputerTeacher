@props(['site'])
<style>
:root,body{--color-brand-saudi:{{ $site['accent'] }};--color-brand-cobalt:var(--color-brand-saudi);--color-brand-saudi-deep:{{ $site['deep'] }};--color-brand-saudi-hover:var(--color-brand-saudi-deep);--color-brand-cobalt-hover:var(--color-brand-saudi-deep);--color-brand-saudi-soft:color-mix(in srgb,var(--color-brand-saudi) 8%,white);--color-brand-saudi-border:color-mix(in srgb,var(--color-brand-saudi) 35%,white);--color-brand-cobalt-soft:var(--color-brand-saudi-soft);--color-brand-saudi-deep-hover:color-mix(in srgb,var(--color-brand-saudi-deep) 88%,black)}
</style>
