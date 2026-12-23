<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>صيانة الموقع</title>@fonts
@vite(['resources/css/app.css','resources/js/app.js'])
<x-brand :site="$site"/></head>
<body class="grid place-items-center bg-surface min-h-dvh p-5"><main class="bg-canvas rounded-card border border-line p-8 text-center max-w-lg">
<x-mark class="justify-center"/><h1 class="mt-6 text-xl font-semibold">الموقع تحت الصيانة</h1>
<p class="text-ink-secondary text-sm my-5 leading-7">{{ $site['message'] }}</p>
@auth<form method="post" action="{{ route('logout') }}">@csrf<x-ui.button type="submit">تسجيل الخروج</x-ui.button></form>
@else<a href="{{ route('login') }}" class="text-brand-saudi text-sm">دخول الإدارة</a>@endauth
</main></body></html>
