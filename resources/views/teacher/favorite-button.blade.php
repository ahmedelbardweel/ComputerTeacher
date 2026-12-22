@php($favoriteLabel = $file->favorite_id?'إزالة من المفضلة':'إضافة إلى المفضلة')
<form method="post" action="{{ route('teacher.favorite',$file) }}">
    @csrf
    @method($file->favorite_id?'DELETE':'PUT')
    <button type="submit" title="{{ $favoriteLabel }}" aria-label="{{ $favoriteLabel }} · {{ $file->name }}" aria-pressed="{{ $file->favorite_id?'true':'false' }}"
        @class(['ds-focus grid size-8 place-items-center cursor-pointer rounded-control border transition',
            'text-brand-saudi bg-brand-saudi-soft border-brand-saudi-border [&_svg]:fill-current'=>$file->favorite_id,
            'text-ink-secondary border-line hover:text-brand-saudi hover:bg-brand-saudi-soft'=>!$file->favorite_id])>
        <x-icon name="teacher.favorites"/>
    </button>
</form>
