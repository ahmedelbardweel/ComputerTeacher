<?php

namespace App\Http\Requests;

use App\Models\MessageSetting;
use App\Services\Taqnyat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MessageSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-messages');
    }

    public function rules(): array
    {
        $testing = $this->routeIs('messages.test');
        $mail = $this->route('service') === 'brevo';
        $required = ($testing || $this->boolean('enabled')) ? 'required' : 'nullable';
        $rules = [
            'enabled' => [Rule::requiredIf(! $testing), 'boolean'],
            'secret' => ['nullable', 'string', 'max:1024', 'regex:/\A[!-~]+\z/'],
            'sender_name' => [$required, 'string', 'max:100', 'not_regex:/[\r\n]/', 'not_regex:/^xsmtpsib-/i'],
        ];
        if ($mail) {
            $rules['login'] = [$required, 'string', 'max:255', 'email'];
            $rules['sender_email'] = [$required, 'string', 'max:255', 'email'];
        }
        if ($testing) {
            $rules['recipient'] = $mail ? ['required', 'string', 'email', 'max:255'] : ['required', 'string', 'max:32', function (string $key, mixed $value, \Closure $fail): void {
                if (! is_string($value) || ! Taqnyat::recipient($value)) {
                    $fail('أدخل رقم جوال سعودي أو رقمًا دوليًا مع رمز الدولة.');
                }
            }];
        }

        return $rules;
    }

    public function applyTo(MessageSetting $setting): void
    {
        $setting->fill($this->safe()->only(['enabled', 'sender_name', 'sender_email', 'login']));
        if ($this->filled('secret')) {
            $setting->secret = $this->validated('secret');
        }
        if (($this->routeIs('messages.test') || $setting->enabled) && ! filled($setting->credential())) {
            throw ValidationException::withMessages(['secret' => 'أضف مفتاح الخدمة أولًا.']);
        }
    }

    public function messages(): array
    {
        return [
            'enabled.*' => 'حدد حالة الخدمة.',
            'login.*' => 'أدخل بريد تسجيل الدخول الخاص بخدمة SMTP في Brevo.',
            'sender_email.*' => 'أدخل بريد المرسل المعتمد في Brevo.',
            'sender_name.*' => 'تحقق من اسم المرسل.',
            'secret.*' => 'أدخل المفتاح دون مسافات أو أسطر إضافية.',
            'recipient.*' => $this->route('service') === 'brevo' ? 'أدخل بريدًا صحيحًا لاستقبال الاختبار.' : 'أدخل رقمًا صحيحًا لاستقبال الاختبار.',
        ];
    }
}
