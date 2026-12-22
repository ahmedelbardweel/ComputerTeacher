<?php

namespace App\Http\Requests;

use App\AcademicSection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcademicRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-content');
    }

    public function rules(): array
    {
        /** @var AcademicSection $section */
        $section = $this->route('section');
        $unique = Rule::unique($section->model()->getTable(), 'name');
        if ($id = $this->route('record')) {
            $unique->ignore((int) $id);
        }
        $rules = ['is_active' => ['required', 'boolean']];
        if ($key = $section->foreignKey()) {
            $rules[$key] = ['bail', 'required', 'integer', Rule::exists($section->parent()->model()->getTable(), 'id')];
            $unique->where($key, $this->integer($key));
        }
        $rules['name'] = ['bail', 'required', 'string', 'max:120', $unique];
        if ($section->dated()) {
            $rules['starts_on'] = ['bail', 'required', 'date_format:Y-m-d'];
            $rules['ends_on'] = ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:starts_on'];
        }
        if ($section === AcademicSection::Courses) {
            $rules['terms'] = ['sometimes', 'array'];
            $rules['terms.*'] = ['bail', 'integer', 'distinct', 'exists:terms,id'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'هذا الاسم مستخدم بالفعل في هذا القسم أو ضمن المجموعة المحددة.',
            'starts_on.required' => 'حدد تاريخ البداية.',
            'ends_on.required' => 'حدد تاريخ النهاية.',
            'date_format' => 'أدخل تاريخًا صحيحًا.',
            'ends_on.after_or_equal' => 'لا يمكن أن تسبق النهاية تاريخ البداية.',
            'integer' => 'اختر قيمة صحيحة من القائمة.',
            'exists' => 'السجل المرتبط غير موجود. حدّث الصفحة واختر من القائمة.',
            'terms.array' => 'اختر الفصول الدراسية من القائمة.',
            'terms.*.distinct' => 'تكرر اختيار الفصل الدراسي.',
        ];
    }

    public function attributes(): array
    {
        return ['stage_id' => 'المرحلة', 'academic_year_id' => 'السنة الدراسية', 'grade_id' => 'الصف', 'is_active' => 'الحالة'];
    }
}
