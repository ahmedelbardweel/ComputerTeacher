<?php

namespace App\Http\Requests;

use App\Services\DocumentCatalog;
use App\Services\DocumentTemplates;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TeacherDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('teacher');
    }

    public function rules(): array
    {
        $kind = $this->route('kind');
        $fields = DocumentCatalog::fields($kind);
        $rules = [
            'title' => ['required', 'string', 'max:'.($kind === 'certificate' ? 65 : 150)],
            'template' => ['required', 'string', in_array($kind, DocumentTemplates::KINDS, true) ? 'max:32' : Rule::in(array_keys(DocumentCatalog::TEMPLATES))],
            'fields' => ['required', 'array:'.implode(',', array_keys($fields))],
        ];
        foreach ($fields as $key => $field) {
            $rules['fields.'.$key] = [($field[2] ?? false) ? 'required' : 'nullable', ...match ($field[1]) {
                'date' => ['date_format:Y-m-d'],
                'number' => ['integer', 'between:'.($key === 'minutes' ? 1 : 0).',99999'],
                'email' => ['email', 'max:150'],
                'area' => ['string', 'max:'.($key === 'reason' ? 260 : 4000)],
                default => ['string', 'max:'.($kind === 'certificate' ? 70 : 160)],
            }];
        }
        if (isset(DocumentCatalog::COLUMNS[$kind])) {
            $columns = array_keys(DocumentCatalog::COLUMNS[$kind]);
            $rules['rows'] = ['required', 'array', 'max:100'];
            $rules['rows.*'] = ['array:'.implode(',', $columns)];
            foreach ($columns as $column) {
                $rules['rows.*.'.$column] = [$column === 'name' ? 'required' : 'nullable', 'string', 'max:160'];
            }
        }
        if ($kind === 'exam') {
            $rules['questions'] = ['required', 'array', 'list', 'max:80'];
            $rules['questions.*'] = ['integer', 'distinct', 'min:1'];
        }
        if (in_array($kind, ['portfolio', 'report'], true)) {
            $rules['evidence'] = ['sometimes', 'array', 'list', 'max:6'];
            $rules['evidence.*'] = ['bail', 'file', 'max:5120', 'extensions:jpg,jpeg,png,webp,pdf', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf'];
            $rules['remove'] = ['sometimes', 'array', 'list', 'max:6'];
            $rules['remove.*'] = ['integer', 'distinct'];
        }

        return $rules;
    }

    public function attributes(): array
    {
        $labels = ['title' => 'عنوان المستند', 'template' => 'القالب'];
        foreach (DocumentCatalog::fields($this->route('kind')) as $key => $field) {
            $labels['fields.'.$key] = $field[0];
        }

        return $labels;
    }

    public function messages(): array
    {
        return [
            'required' => 'حقل :attribute مطلوب.', 'max.string' => 'لا يتجاوز :attribute عدد :max حرفًا.',
            'questions.*' => 'اختر من سؤال واحد إلى 80 سؤالًا مختلفًا.',
            'rows.*' => 'أضف من صف واحد إلى 100 صف وأدخل الأسماء.',
            'rows.*.name.required' => 'أدخل الاسم في كل صف أو احذف الصف الفارغ.',
            'evidence.*' => 'أرفق حتى 6 ملفات PDF أو صور JPG أو PNG أو WEBP، بحد 5 ميجابايت لكل ملف.',
            'evidence.*.*' => 'تحقّق من نوع المرفق وحجمه. الحد الأقصى 5 ميجابايت.',
        ];
    }
}
