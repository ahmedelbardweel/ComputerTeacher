<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileRequest;
use App\Models\MessageSetting;
use App\PhoneNumber;
use App\Services\DeviceManager;
use App\Services\PhoneVerification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AccountController extends Controller
{
    public function index(Request $request, PhoneVerification $phones): View
    {
        return view('account', ['user' => $request->user(), 'smsReady' => $phones->configured(), 'mailStatus' => MessageSetting::mailStatus()]);
    }

    public function update(ProfileRequest $request, DeviceManager $devices): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->safe()->except('current_password'));
        $sensitive = $user->isDirty(['email', 'phone']);
        if ($sensitive) {
            $user->setRememberToken(Str::random(60));
        }
        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['email' => 'البريد الإلكتروني مستخدم بالفعل.']);
        }
        if ($sensitive) {
            $devices->revoke($user, $devices->current($request));
            $request->session()->regenerate();
        }

        return to_route('account')->with('success', $sensitive ? 'حُفظت البيانات وأُنهيت الجلسات الأخرى. تحقّق من بيانات الاتصال الجديدة.' : 'تم حفظ بياناتك الشخصية.');
    }

    public function sendEmail(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return to_route('account')->with('success', 'البريد الإلكتروني موثّق بالفعل.');
        }
        $status = MessageSetting::mailStatus();
        if ($status === 'disabled') {
            return to_route('account')->withErrors(['email' => 'إرسال البريد الإلكتروني متوقف حاليًا.']);
        }
        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (TransportExceptionInterface) {
            return to_route('account')->withErrors(['email' => 'تعذّر إرسال رابط التحقق. تواصل مع الإدارة.']);
        }

        return to_route('account')->with('success', $status === 'log' ? 'البريد في وضع السجل المحلي. لم تُرسل رسالة خارجية.' : 'أرسلنا رابط التحقق إلى بريدك. صلاحيته 60 دقيقة.');
    }

    public function verifyEmail(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        return to_route('account')->with('success', 'تم توثيق البريد الإلكتروني.');
    }

    public function sendPhone(Request $request, PhoneVerification $phones): RedirectResponse
    {
        $phones->send($request->user());

        return to_route('account')->with('success', 'أرسلنا رمز تحقق إلى جوالك. صلاحيته خمس دقائق.');
    }

    public function verifyPhone(Request $request, PhoneVerification $phones): RedirectResponse
    {
        if (is_string($request->input('code'))) {
            $request->merge(['code' => PhoneNumber::normalize($request->input('code'))]);
        }
        $data = $request->validate(['code' => ['required', 'string', 'regex:/^[0-9]{6}$/D']], ['code.*' => 'أدخل رمز التحقق المكوّن من ستة أرقام.']);
        if (! $phones->verify($request->user(), $data['code'])) {
            return to_route('account')->withErrors(['code' => 'الرمز غير صحيح أو انتهت صلاحيته. اطلب رمزًا جديدًا عند الحاجة.']);
        }

        return to_route('account')->with('success', 'تم توثيق رقم الجوال.');
    }
}
