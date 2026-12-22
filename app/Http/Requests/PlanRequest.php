<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-billing');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('plans')->ignore($this->route('plan'))],
            'description' => 'nullable|string|max:1000',
            'price' => ['bail', 'required', 'regex:/^[0-9]{1,6}(?:\.[0-9]{1,2})?$/D', 'numeric', 'min:1'],
            'days' => 'required|integer|between:1,366',
            'trial_days' => 'sometimes|required|integer|between:0,30',
            'device_limit' => 'sometimes|required|integer|between:1,50',
            'is_active' => 'required|boolean',
            'offerings' => 'required|array|min:1',
            'offerings.*' => 'bail|integer|distinct|exists:course_offerings,id',
        ];
    }

    public function amount(): int
    {
        [$whole,$fraction] = array_pad(explode('.', (string) $this->validated('price')), 2, '');

        return ((int) $whole) * 100 + (int) str_pad($fraction, 2, '0');
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'اسم الباقة مستخدم بالفعل.',
            'price.*' => 'أدخل سعرًا من 1 إلى 999999.99 ريال بمنزلتين عشريتين كحد أقصى.',
            'days.*' => 'اختر مدة بين يوم و366 يومًا.',
            'trial_days.*' => 'اختر من صفر إلى 30 يومًا للتجربة المجانية.',
            'device_limit.*' => 'أدخل عدد الأجهزة من 1 إلى 50.',
            'offerings.*' => 'اختر مقررًا واحدًا على الأقل من القائمة.',
            'offerings.*.*' => 'تحقق من المقررات المختارة.',
        ];
    }
}
