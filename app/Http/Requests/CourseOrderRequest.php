<?php

namespace App\Http\Requests;

use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('teacher');
    }

    public function rules(): array
    {
        $visible = Course::visibleToTeachers()->pluck('id');

        return [
            'order' => ['required', 'array', 'list', 'size:'.$visible->count()],
            'order.*' => ['required', 'integer', 'distinct', Rule::in($visible)],
            'pinned' => 'sometimes|array|list',
            'hidden' => 'sometimes|array|list',
            'pinned.*' => ['integer', 'distinct', Rule::in($visible)],
            'hidden.*' => ['integer', 'distinct', Rule::in($visible)],
        ];
    }

    public function messages(): array
    {
        return array_fill_keys(['order.*', 'order.*.*', 'pinned.*', 'pinned.*.*', 'hidden.*', 'hidden.*.*'],
            'تغيّرت قائمة المقررات أو تكرّر أحدها. حدّث الصفحة وأعد الترتيب.');
    }
}
