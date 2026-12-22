<?php

namespace App\Http\Requests;

use App\Role;
use App\Services\SupportTickets;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class SupportMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('teacher') || $this->user()->can('admin');
    }

    public function rules(): array
    {
        $rules = [
            'body' => ['required', 'string', 'max:5000'],
            'attachments' => ['sometimes', 'array', 'list', 'max:3'],
            'attachments.*' => [
                'bail', 'required', 'file', 'max:5120', 'extensions:pdf,jpg,jpeg,png,webp',
                function (string $attribute, UploadedFile $file, Closure $fail): void {
                    $extension = strtolower($file->getClientOriginalExtension());
                    $type = match ($extension) {
                        'jpg','jpeg' => 'image/jpeg',
                        'png' => 'image/png',
                        'webp' => 'image/webp',
                        'pdf' => 'application/pdf',
                        default => null,
                    };
                    if (! $type || mime_content_type($file->getPathname()) !== $type || ($extension !== 'pdf' && ! @getimagesize($file->getPathname()))) {
                        $fail('محتوى المرفق لا يطابق نوع الملف.');
                    }
                },
            ],
        ];
        if ($this->routeIs('*.support.store')) {
            $rules['subject'] = ['required', 'string', 'max:150'];
            $rules['category'] = ['required', 'string', Rule::in(array_keys(SupportTickets::CATEGORIES))];
            $rules['priority'] = ['required', 'string', Rule::in(array_keys(SupportTickets::PRIORITIES))];
            if ($this->user()->can('admin')) {
                $rules['email'] = ['bail', 'required', 'email', 'max:255', Rule::exists('users', 'email')->where('role', Role::Teacher->value)->where('is_active', true)];
            }
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'subject.*' => 'أدخل عنوانًا للتذكرة لا يتجاوز 150 حرفًا.',
            'body.*' => 'اكتب رسالة لا تتجاوز 5000 حرف.',
            'email.*' => 'أدخل البريد الإلكتروني لحساب معلم نشط.',
            'category.*' => 'اختر قسم التذكرة.',
            'priority.*' => 'اختر أولوية التذكرة.',
            'attachments.*.max' => 'الحد الأقصى لكل مرفق 5 ميجابايت.',
            'attachments.*.extensions' => 'يمكن إرفاق ملف PDF أو صورة JPG أو PNG أو WEBP فقط.',
            'attachments.*.uploaded' => 'تعذّر رفع المرفق. تحقق من حجمه وأعد المحاولة.',
            'attachments.*' => 'اختر ثلاثة مرفقات صالحة كحد أقصى.',
        ];
    }
}
