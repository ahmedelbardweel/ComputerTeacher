@props(['items'])
@if($items->hasPages())
<nav class="flex justify-center items-center gap-5 pt-5">
@if($items->previousPageUrl())<x-ui.button variant="neutral" :href="$items->previousPageUrl()">السابق</x-ui.button>@endif
{{ $items->currentPage() }} من {{ $items->lastPage() }}
@if($items->nextPageUrl())<x-ui.button variant="neutral" :href="$items->nextPageUrl()">التالي</x-ui.button>@endif
</nav>
@endif
