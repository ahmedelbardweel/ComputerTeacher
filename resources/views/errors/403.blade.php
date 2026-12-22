<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>الوصول غير متاح | معلم الحاسب</title>
<link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
@fonts
@vite('resources/css/app.css')
</head>
<body class="grid place-items-center min-h-dvh p-5">
<main class="max-w-lg p-9 rounded-card bg-white">
<x-mark/>
<h1 class="ds-page-title mt-8">الوصول غير متاح</h1>
@if(request()->routeIs('verification.verify'))
<p class="my-5 text-ink-secondary">رابط التحقق منتهي الصلاحية أو لا يخص حسابك الحالي. تأكد من حسابك واطلب رابطًا جديدًا.</p>
<x-ui.button :href="route('account')" variant="outline">حسابي</x-ui.button>
@else
<p class="my-5 text-ink-secondary">لا يملك حسابك صلاحية فتح هذه الصفحة. تواصل مع مالك النظام إذا كنت تحتاج إلى الوصول إليها.</p>
@endif
<x-ui.button :href="route('home')" variant="cobalt">العودة إلى الرئيسية</x-ui.button>
</main>
</body>
</html>
