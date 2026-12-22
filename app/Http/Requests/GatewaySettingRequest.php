<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GatewaySettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-gateways');
    }

    public function rules(): array
    {
        return [
            'enabled' => [Rule::requiredIf($this->routeIs('gateways.update')), 'boolean'],
            'mode' => ['required', 'string', 'in:test,live'],
            'test_secret' => ['nullable', 'string', 'max:512', 'regex:/\Ask_test_[A-Za-z0-9_-]+\z/'],
            'live_secret' => ['nullable', 'string', 'max:512', 'regex:/\Ask_live_[A-Za-z0-9_-]+\z/'],
            'merchant_id' => [Rule::prohibitedIf($this->route('gateway') !== 'tap'), 'nullable', 'string', 'max:100', 'regex:/\A(?![sp]k_)[A-Za-z0-9_-]+\z/'],
        ];
    }

    public function messages(): array
    {
        return [
            'enabled.*' => 'اختر حالة البوابة.',
            'mode.*' => 'اختر الوضع التجريبي أو الفعلي.',
            'test_secret.*' => 'أدخل مفتاحًا سريًا تجريبيًا يبدأ بـ sk_test_ دون مسافات.',
            'live_secret.*' => 'أدخل مفتاحًا سريًا فعليًا يبدأ بـ sk_live_ دون مسافات.',
            'merchant_id.*' => 'تحقق من معرّف التاجر الخاص بتاب.',
        ];
    }
}
