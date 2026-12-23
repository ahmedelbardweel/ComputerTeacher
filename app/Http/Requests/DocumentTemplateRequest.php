<?php

namespace App\Http\Requests;

use App\Services\DocumentTemplates;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DocumentTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-content');
    }

    public function rules(): array
    {
        $unique = Rule::unique('document_templates', 'name')->where('kind', $this->route('kind'));
        if ($this->route('template') !== null) {
            $unique->ignore((int) $this->route('template'));
        }

        return [
            'name' => ['bail', 'required', 'string', 'max:80', $unique],
            'layout' => ['required', 'string', Rule::in(array_keys(DocumentTemplates::LAYOUTS))],
            'font' => ['required', 'string', Rule::in(array_keys(DocumentTemplates::FONTS))],
            'accent' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'],
            'decoration' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'],
            'heading' => 'nullable|string|max:70',
            'footer' => 'nullable|string|max:90',
            'enabled' => 'required|boolean',
            'revision' => [$this->route('template') === null ? 'nullable' : 'required', 'integer', 'min:1'],
            'audience' => ['required', 'string', Rule::in(array_keys(DocumentTemplates::AUDIENCES))],
            'plans' => 'exclude_unless:audience,plans|required|array|list|min:1',
            'plans.*' => 'integer|distinct|exists:plans,id',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'أدخل اسم القالب.', 'name.unique' => 'اسم القالب مستخدم في هذا النوع من المستندات.',
            'plans.required' => 'حدّد باقة واحدة على الأقل.', 'plans.*.*' => 'تحقّق من الباقات المختارة.',
            'accent.*' => 'اختر لونًا رئيسيًا صالحًا.', 'decoration.*' => 'اختر لونًا صالحًا للتفاصيل.',
            'font.*' => 'اختر خطًا من القائمة.', 'layout.*' => 'اختر تصميمًا من القائمة.',
            'heading.max' => 'العبارة الافتتاحية لا تتجاوز 70 حرفًا.', 'footer.max' => 'التذييل لا يتجاوز 90 حرفًا.',
        ];
    }
}
