<?php

use App\Models\Invoice;
use App\Models\User;
use App\Services\Checkout;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

Artisan::command('platform:setup', function (): int {
    if (User::exists()) {
        $this->error('تم إعداد الحسابات مسبقًا.');

        return 1;
    }
    if (! Storage::disk('local')->put('owner-code.txt', Str::random(24))) {
        return 1;
    }
    $this->info('storage/app/private/owner-code.txt');

    return 0;
})->purpose('إنشاء رمز إعداد المالك الأول');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('billing:sync', function (Checkout $checkout): int {
    $pending = Invoice::where('status', 'pending');
    (clone $pending)->whereNull('provider_id')->where('pay_before', '<=', now())->update(['status' => 'expired']);
    $errors = 0;
    foreach ($pending->whereNotNull('provider_id')->lazyById(50) as $bill) {
        try {
            $checkout->refresh($bill);
        } catch (ValidationException) {
            $this->warn('تعذر التحقق من الفاتورة '.$bill->number);
            $errors++;
        }
    }

    return $errors ? 1 : 0;
})->purpose('التحقق من عمليات الدفع المعلقة وإغلاق الطلبات المنتهية');

Schedule::command('billing:sync')->everyFiveMinutes()->withoutOverlapping()->runInBackground();
Schedule::command('invoices:mail')->everyMinute()->withoutOverlapping(20)->runInBackground();
