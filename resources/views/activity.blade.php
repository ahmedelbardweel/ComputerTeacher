<x-platform title="سجل التغييرات">
<section class="rounded-card bg-white p-6 divide-y divide-line">
@forelse($events as $event)
<div class="py-4 flex flex-wrap gap-3 justify-between"><div><h2 class="font-medium">{{ $event->action }} · {{ $event->member }}</h2>
<p class="text-ink-secondary">بواسطة {{ $event->actor }}</p></div><time dir="ltr">{{ $event->created_at }} UTC</time></div>
@empty
<p class="text-center py-10 text-ink-secondary">ستظهر هنا عمليات إضافة الحسابات وتعديلها.</p>
@endforelse
<x-pages :items="$events"/>
</section></x-platform>
