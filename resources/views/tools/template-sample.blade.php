<span aria-hidden="true" @class(['block bg-white border border-line shrink-0 overflow-hidden text-center', 'w-14 h-16 p-1.5'=>$small,'w-36 h-28 p-3'=>!$small&&$kind==='certificate','w-28 h-36 p-3'=>!$small&&$kind!=='certificate']) style="--main:{{ $sampleDesign['accent'] }};--detail:{{ $sampleDesign['decoration'] }};color:var(--main);font-family:{{ $sampleDesign['font'] }},Arial">
    <span class="block h-full p-1" style="{{ match($sampleDesign['layout']){'classic'=>'border-block:3px double var(--detail)','modern'=>'border-top:5px solid var(--main)','framed'=>'border:2px solid var(--main);border-inline-start:4px solid var(--detail)',default=>'border-bottom:1px solid var(--main)'} }}">
        @if($kind==='certificate')
            <span class="inline-block rounded-full border-2 size-3" style="border-color:var(--detail)"></span>
        @endif
        @if($small)
            <span class="block mx-auto w-3/4 h-1 my-1 bg-current"></span>
        @else
            <span class="block text-[11px] font-bold mb-2">{{ App\Services\DocumentCatalog::TYPES[$kind][3] }}</span>
        @endif
        @foreach(range(1,$small?2:($kind==='certificate'?3:7)) as $index)
            <span @class(['block h-0.5 bg-line-strong mb-1','w-2/3 mx-auto'=>$kind==='certificate'||$index%3===0])></span>
        @endforeach
    </span>
</span>
