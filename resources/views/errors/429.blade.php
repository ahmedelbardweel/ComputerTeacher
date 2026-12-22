<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>محاولات كثيرة | معلم الحاسب</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @fonts
    @vite('resources/css/app.css')
</head>
<body class="grid min-h-dvh place-items-center bg-surface p-5">
    <main class="max-w-lg rounded-card border border-line bg-canvas p-8">
        <x-mark/>
        <h1 class="ds-page-title mt-6">محاولات كثيرة</h1>
        <p class="my-4 text-sm text-ink-secondary">انتظر قليلًا قبل إعادة المحاولة. إذا طلبت رسالة تحقق، راجع رسائلك أولًا.</p>
        <x-ui.button :href="route(auth()->check()?'account':'login')">العودة إلى {{ auth()->check()?'حسابي':'تسجيل الدخول' }}</x-ui.button>
    </main>
</body>
</html>
