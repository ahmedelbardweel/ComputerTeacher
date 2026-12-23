<!doctype html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Security-Policy" content="default-src 'none'; style-src 'unsafe-inline'; img-src data:">
    <title>{{ $doc->title }}</title>
    @php($design=$data['design'])
    @include('tools.paper-style')
</head>
<body class="{{ $doc->template }}">
@if($kind==='certificate')
    @foreach($data['names'] as $name)
        <article class="cert">
            <div class="frame">
                <strong>{{ $values['school'] }}</strong>
                <svg aria-hidden="true" width="67" height="74" viewBox="0 0 80 90" fill="none" stroke="var(--gold)" stroke-width="2">
                    <path d="M23 54L13 86l15-7 9 8 4-28M56 54l11 32-15-7-9 8-4-28"/>
                    <circle cx="40" cy="33" r="30" fill="white"/><circle cx="40" cy="33" r="24" stroke="var(--ink)"/>
                    <path d="M40 17l4.5 10.5 11.5 1-9 8 2.5 12L40 42l-10 6 3-12-9-7.5 11.5-1z" fill="var(--gold)"/>
                </svg>
                <h1>{{ $doc->title }}</h1>
                <span data-heading data-default="تُمنح هذه الشهادة إلى">{{ $design['heading']??'تُمنح هذه الشهادة إلى' }}</span>
                <div class="recipient">{{ $name }}</div>
                <p>{{ $values['reason'] }}</p>
                <div class="signature"><div>{{ $values['position'] }}<br><strong>{{ $values['signer'] }}</strong></div><bdi>{{ $values['date'] }}</bdi></div>
                <footer>{{ $design['footer'] }}</footer>
            </div>
        </article>
    @endforeach
@else
    <main class="sheet">
        <header>
            @if($kind==='cv')
                <small data-heading>{{ $design['heading'] }}</small>
                <h1>{{ $values['teacher'] }}</h1>
                <p>{{ $values['job'] }}</p>
            @else
                @php($defaultHeading=$answerKey?'نموذج الإجابة':App\Services\DocumentCatalog::TYPES[$kind][3])
                <small data-heading data-default="{{ $defaultHeading }}">{{ $design['heading']??$defaultHeading }}</small>
                <h1>{{ $doc->title }}</h1>
            @endif
        </header>
        <div class="details">
            @foreach($fields as $key=>$field)
                @continue($field[1]==='area' || blank($values[$key]??null) || ($kind==='cv' && in_array($key,['teacher','job'])))
                <div><span>{{ $field[0] }}</span><bdi>{{ $values[$key] }}</bdi></div>
            @endforeach
            @if($kind==='exam')
                <div><span>الدرجة الكلية</span>{{ collect($data['questions'])->sum('points') }}</div>
                @unless($answerKey)<div>اسم الطالب ........................................</div>@endunless
            @endif
        </div>
        @foreach($fields as $key=>$field)
            @if($field[1]==='area' && filled($values[$key]??null))
                <section class="block"><h2>{{ $field[0] }}</h2><p>{{ $values[$key] }}</p></section>
            @endif
        @endforeach
        @if(isset($data['rows']))
            <table>
                <thead><tr><th style="width:7%">م</th>@foreach(App\Services\DocumentCatalog::COLUMNS[$kind] as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach($data['rows'] as $row)
                        <tr><td>{{ $loop->iteration }}</td>@foreach(App\Services\DocumentCatalog::COLUMNS[$kind] as $key=>$label)<td>{{ $row[$key]??'' }}</td>@endforeach</tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        @foreach($data['questions']??[] as $question)
            <div class="exam">
                <span class="points">{{ $question['points'] }} درجة</span>
                <strong>س{{ $loop->iteration }} · {{ $question['prompt'] }}</strong>
                @if($question['choices'])
                    <div class="answers">@foreach($question['choices'] as $choice)<span>{{ ['أ','ب','ج','د'][$loop->index] }}) {{ $choice }}</span>@endforeach</div>
                @elseif(!$answerKey)
                    <div class="line"></div><div class="line"></div><div class="line"></div>
                @endif
                @if($answerKey)<div class="answer">الإجابة النموذجية · {{ $question['answer'] }}</div>@endif
            </div>
        @endforeach
        @if($evidence->isNotEmpty())
            <section class="block"><h2>فهرس الشواهد</h2><ol>@foreach($evidence as $file)<li>{{ $file->name }}</li>@endforeach</ol></section>
        @endif
        <footer>{{ $design['footer'] }}</footer>
    </main>
@endif
</body>
</html>
