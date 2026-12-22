<?php

namespace App\Http\Controllers;

use App\Models\MessageSetting;
use App\Models\User;
use App\Services\DeviceManager;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordResetController extends Controller
{
    public function requestForm(): View
    {
        return view('access', ['mode' => 'forgot', 'mailStatus' => MessageSetting::mailStatus()]);
    }

    public function send(Request $request): RedirectResponse
    {
        if (MessageSetting::mailStatus() === 'disabled') {
            return to_route('password.request')->withErrors(['email' => 'إرسال البريد متوقف حاليًا. تواصل مع الإدارة لاستعادة الحساب.']);
        }
        $data = $request->validate(['email' => 'required|string|email|max:255']);
        try {
            Password::sendResetLink(['email' => Str::lower($data['email']), 'is_active' => true]);
        } catch (TransportExceptionInterface) {
            logger()->warning('تعذّر إرسال بريد استعادة كلمة المرور.');
        }

        return to_route('password.request')->with('success', 'إذا كان البريد مرتبطًا بحساب نشط، فسيصلك رابط الاستعادة. تحقّق من الرسائل غير المرغوب فيها أيضًا.');
    }

    public function form(Request $request, string $token): View
    {
        return view('access', ['mode' => 'reset', 'token' => $token, 'email' => $request->string('email')->toString()]);
    }

    public function reset(Request $request, DeviceManager $devices): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|string|email|max:255', 'token' => 'required|string|max:255',
            'password' => 'required|string|min:12|max:72|confirmed']);
        $data['email'] = Str::lower($data['email']);
        $data['is_active'] = true;
        $status = DB::transaction(function () use ($data, $devices) {
            User::where('email', $data['email'])->lockForUpdate()->first();

            return Password::reset($data, function (User $user, string $password) use ($devices): void {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                $devices->revoke($user);
                event(new PasswordReset($user));
            });
        });
        if ($status !== Password::PASSWORD_RESET) {
            return to_route('password.request')->withErrors(['email' => 'رابط الاستعادة غير صالح أو انتهت صلاحيته. اطلب رابطًا جديدًا.']);
        }

        return to_route('login')->with('success', 'تم تعيين كلمة المرور وإنهاء الجلسات السابقة. سجّل الدخول بكلمتك الجديدة.');
    }
}
