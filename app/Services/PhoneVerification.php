<?php

namespace App\Services;

use App\Models\MessageSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class PhoneVerification
{
    public function __construct(private Taqnyat $sms) {}

    public function configured(): bool
    {
        $setting = MessageSetting::forService('taqnyat');

        return $setting->enabled && filled($setting->credential()) && filled($setting->sender_name);
    }

    public function send(User $user): void
    {
        $setting = MessageSetting::forService('taqnyat');
        if (! $setting->enabled || ! $setting->credential() || ! $setting->sender_name) {
            throw ValidationException::withMessages(['phone' => 'إرسال الرسائل غير مهيأ حاليًا. تواصل مع إدارة المنصة.']);
        }
        $phone = (string) $user->phone;
        $recipient = Taqnyat::recipient($phone);
        if ($user->phone_verified_at || ! $recipient) {
            throw ValidationException::withMessages(['phone' => 'راجع رقم الجوال وأضف رمز الدولة للأرقام غير السعودية.']);
        }
        $limit = 'phone-verify:'.hash('sha256', $recipient);
        if (RateLimiter::tooManyAttempts($limit, 5)) {
            throw ValidationException::withMessages(['phone' => 'تجاوزت حد الرسائل لهذا الرقم. أعد المحاولة لاحقًا.']);
        }
        RateLimiter::hit($limit, 3600);
        $code = (string) random_int(100000, 999999);
        $hash = Hash::make($code);
        $updated = User::whereKey($user->id)->where('phone', $phone)->whereNull('phone_verified_at')->update([
            'phone_code_hash' => $hash, 'phone_code_expires_at' => now()->addMinutes(5), 'phone_code_attempts' => 0,
        ]);
        if (! $updated) {
            throw ValidationException::withMessages(['phone' => 'تغير رقم الهاتف. حدّث الصفحة ثم أعد المحاولة.']);
        }
        if ($this->sms->send($setting, $recipient, "رمز التحقق في منصة معلم الحاسب هو {$code}. صالح لمدة 5 دقائق. لا تشاركه مع أحد.")) {
            return;
        }
        User::whereKey($user->id)->where('phone_code_hash', $hash)->update(['phone_code_hash' => null, 'phone_code_expires_at' => null]);
        throw ValidationException::withMessages(['phone' => 'تعذّر إرسال الرمز عبر تقنيات. حاول مرة أخرى بعد دقيقة.']);
    }

    public function verify(User $user, string $code): bool
    {
        return DB::transaction(function () use ($user, $code): bool {
            $row = User::lockForUpdate()->findOrFail($user->id);
            if (! $row->phone_code_hash || ! $row->phone_code_expires_at?->isFuture() || $row->phone !== $user->phone) {
                return false;
            }
            if (! Hash::check($code, $row->phone_code_hash)) {
                $row->phone_code_attempts++;
                if ($row->phone_code_attempts >= 5) {
                    $row->clearPhoneCode();
                }
                $row->save();

                return false;
            }
            $row->phone_verified_at = now();
            $row->clearPhoneCode();
            $row->save();

            return true;
        });
    }
}
