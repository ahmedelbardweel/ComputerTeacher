<!doctype html>
<html dir="rtl" lang="ar">
<body style="font-family:Tahoma,Arial,sans-serif;background:#f6f7f8;color:#151b18;padding:24px">
<div style="max-width:520px;margin:auto;background:white;border:1px solid #dce4df;border-radius:5px;padding:24px;line-height:1.9">
    <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px">
        <img src="{{ asset('images/logo.png') }}" alt="معلم الحاسب" style="height:28px;width:auto;display:inline-block;vertical-align:middle">
        <strong style="color:#006c35;font-size:16px">معلم الحاسب</strong>
    </div>
    <h2>{{ $title }}</h2>
    <p>مرحبًا {{ $name }}،</p>
    <p>{{ $text }}</p>
    <p><a href="{{ $url }}" style="display:inline-block;padding:8px 20px;background:#006c35;color:white;border-radius:5px">{{ $title }}</a></p>
    <p>إن لم تطلب ذلك، تجاهل هذه الرسالة ولا تشارك الرابط مع أحد.</p>
    <p style="word-break:break-all;font-size:12px" dir="ltr">{{ $url }}</p>
</div>
</body></html>
