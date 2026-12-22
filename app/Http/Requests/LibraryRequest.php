<?php

namespace App\Http\Requests;

use App\LibrarySection;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class LibraryRequest extends FormRequest
{
    public const EXTENSIONS = 'pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png,webp';

    public function authorize(): bool
    {
        return $this->user()->can('manage-content');
    }

    protected function prepareForValidation(): void
    {
        if ($this->route('section') !== LibrarySection::Files) {
            return;
        }

        $location = $this->input('location');
        if (is_string($location) && preg_match('/^(unit|lesson):([1-9][0-9]*)$/D', $location, $parts)) {
            $this->merge([
                'course_unit_id' => $parts[1] === 'unit' ? $parts[2] : null,
                'lesson_id' => $parts[1] === 'lesson' ? $parts[2] : null,
            ]);
        } else {
            $this->merge(['course_unit_id' => null, 'lesson_id' => null]);
        }
    }

    public function rules(): array
    {
        $course = $this->route('course');
        $section = $this->route('section');
        $record = $this->route('record');
        $rules = [
            'is_active' => ['required', 'boolean'],
            'position' => ['bail', 'required', 'integer', 'between:1,9999'],
        ];
        $unit = Rule::exists('course_units', 'id')->where('course_id', $course->id);
        if ($section === LibrarySection::Files) {
            return $rules + [
                'name' => [$record ? 'required' : 'nullable', 'string', 'max:150'],
                'content_category_id' => ['bail', 'required', 'integer', Rule::exists('content_categories', 'id')->where('course_id', $course->id)],
                'term_id' => ['bail', 'nullable', 'integer', Rule::exists('course_offerings', 'term_id')->where('course_id', $course->id)],
                'location' => ['nullable', 'string', 'regex:/^(unit|lesson):[1-9][0-9]*$/D'],
                'course_unit_id' => ['bail', 'nullable', 'integer', $unit],
                'lesson_id' => ['bail', 'nullable', 'integer', Rule::exists('lessons', 'id')->where('course_id', $course->id)],
                'is_free' => ['required', 'boolean'],
                'uploads' => ['bail', $record ? 'sometimes' : 'required', 'array', 'max:'.($record ? 1 : 10)],
                'uploads.*' => [
                    'bail', 'required', 'file', 'max:51200', 'extensions:'.self::EXTENSIONS,
                    function (string $attribute, UploadedFile $file, Closure $fail): void {
                        $extension = strtolower($file->getClientOriginalExtension());
                        $allowed = in_array($extension, ['jpg', 'jpeg'], true) ? ['jpg', 'jpeg'] : [$extension];
                        if (! in_array($file->guessExtension(), $allowed, true)) {
                            $fail('محتوى الملف لا يطابق امتداده. تأكد من صيغة الملف.');
                        }
                    },
                ],
            ];
        }

        $unique = Rule::unique($section->records($course)->getModel()->getTable(), 'name')->where('course_id', $course->id);
        if ($record) {
            $unique->ignore((int) $record);
        }
        if ($section === LibrarySection::Lessons) {
            $rules['course_unit_id'] = ['bail', 'required', 'integer', $unit];
            $unique->where('course_unit_id', $this->integer('course_unit_id'));
        }
        $rules['name'] = ['bail', 'required', 'string', 'max:150', $unique];

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'الاسم مستخدم بالفعل في هذا المقرر أو الوحدة.',
            'exists' => 'اختر عنصرًا مرتبطًا بهذا المقرر.',
            'integer' => 'أدخل رقمًا صحيحًا.',
            'position.between' => 'اختر ترتيبًا بين 1 و9999.',
            'location.regex' => 'اختر وحدة أو درسًا من القائمة.',
            'uploads.required' => 'اختر ملفًا واحدًا على الأقل.',
            'uploads.array' => 'اختر الملفات من جهازك.',
            'uploads.max' => 'الحد الأقصى :max من الملفات في المرة الواحدة.',
            'uploads.*.max' => 'يجب ألا يتجاوز حجم كل ملف 50 ميجابايت.',
            'uploads.*.uploaded' => 'تعذر رفع الملف. تحقّق من الحجم وأعد المحاولة.',
            'uploads.*.file' => 'الملف غير صالح.',
            'uploads.*.extensions' => 'امتداد الملف غير مدعوم.',
        ];
    }

    public function attributes(): array
    {
        return ['position' => 'الترتيب', 'content_category_id' => 'التصنيف', 'course_unit_id' => 'الوحدة', 'is_active' => 'الحالة', 'is_free' => 'الإتاحة'];
    }
}
