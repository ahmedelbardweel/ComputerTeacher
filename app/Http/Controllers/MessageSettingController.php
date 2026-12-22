<?php

namespace App\Http\Controllers;

use App\Http\Requests\MessageSettingRequest;
use App\Models\MessageSetting;
use App\Services\BrevoMailer;
use App\Services\Taqnyat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class MessageSettingController extends Controller
{
    public function index(): View
    {
        $cards = [];
        foreach (MessageSetting::LABELS as $service => $label) {
            $setting = MessageSetting::forService($service);
            $cards[$service] = [
                'label' => $label, 'enabled' => $setting->enabled, 'saved' => filled($setting->credential()),
                'login' => $setting->login, 'sender_email' => $setting->sender_email, 'sender_name' => $setting->sender_name,
            ];
        }

        return view('messages.settings', compact('cards'));
    }

    public function update(MessageSettingRequest $request, string $service): RedirectResponse
    {
        $label = MessageSetting::LABELS[$service];
        DB::transaction(function () use ($request, $service, $label): void {
            $setting = MessageSetting::where('service', $service)->lockForUpdate()->first() ?? MessageSetting::forService($service);
            $request->applyTo($setting);
            $setting->save();
            DB::table('account_events')->insert([
                'actor_id' => $request->user()->id, 'user_id' => $request->user()->id,
                'action' => 'حفظ إعدادات '.$label.' · '.($setting->enabled ? 'تفعيل' : 'إيقاف'),
            ]);
        });

        return to_route('messages.index')->with('success', 'حُفظت إعدادات '.$label.'.');
    }

    public function test(MessageSettingRequest $request, string $service, BrevoMailer $mail, Taqnyat $sms): JsonResponse
    {
        $setting = MessageSetting::forService($service);
        $request->applyTo($setting);
        $recipient = $request->validated('recipient');
        if ($service === 'brevo') {
            try {
                $ok = $mail->test($setting, $recipient);
            } catch (TransportExceptionInterface) {
                $ok = false;
            }
            $message = $ok ? 'قبلت Brevo رسالة الاختبار. تحقق من صندوق الوارد والرسائل غير المرغوب فيها.' : 'تعذّر إرسال البريد. تحقق من بيانات SMTP وبريد المرسل والاتصال بالمنفذ 587.';
        } else {
            $ok = $sms->send($setting, Taqnyat::recipient($recipient), 'رسالة اختبار من منصة معلم الحاسب للتأكد من إعدادات الإرسال.');
            $message = $ok ? 'قبلت تقنيات رسالة الاختبار. تحقق من وصولها إلى الجوال.' : 'تعذّر إرسال الرسالة. تحقق من المفتاح واسم المرسل والرصيد والسماح لعنوان الخادم.';
        }

        return response()->json(compact('ok', 'message'))->header('Cache-Control','no-store');
    }
}
