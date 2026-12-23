<?php

namespace App\Http\Controllers;

use App\Services\PlatformBackup;
use App\Services\SiteOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class BackupController extends Controller
{
    public function index(PlatformBackup $backups): View
    {
        return view('backups', ['copies' => $backups->available(), 'maintenance' => SiteOptions::get()['maintenance']]);
    }

    public function store(PlatformBackup $backups): RedirectResponse
    {
        try {
            Cache::lock('platform-backup', 3600)->block(2, fn () => $backups->create());
        } catch (Throwable $error) {
            report($error);

            return back()->withErrors(['backup' => 'تعذّر إكمال النسخة. تحقّق من المساحة وتوفر المرفقات وعدم وجود عملية أخرى.']);
        }

        return to_route('backups.index')->with('success', 'حُفظت نسخة مشفرة على الخادم.');
    }

    public function restore(Request $request, PlatformBackup $backups, string $backup): RedirectResponse
    {
        $request->validate(['current_password' => 'required|string|current_password', 'confirm' => 'required|accepted'], ['current_password.*' => 'تحقّق من كلمة مرور المالك.', 'confirm.*' => 'أكّد استبدال البيانات قبل المتابعة.']);
        if (! SiteOptions::get()['maintenance']) {
            return back()->withErrors(['backup' => 'فعّل وضع الصيانة قبل الاستعادة.']);
        }
        try {
            Cache::lock('platform-backup', 3600)->block(2, fn () => $backups->restore($backup, $request->user()));
        } catch (ValidationException $error) {
            throw $error;
        } catch (Throwable $error) {
            report($error);

            return back()->withErrors(['backup' => 'لم تكتمل الاستعادة. تحقّق من صلاحية النسخة وتوافقها مع المنصة.']);
        }
        Auth::logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login')->with('success', 'تمت الاستعادة. سجّل الدخول لمراجعة البيانات وإنهاء الصيانة.');
    }
}
