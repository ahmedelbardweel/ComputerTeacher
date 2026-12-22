<?php

namespace App\Http\Requests;

use App\Services\AdminReports;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('view-finance');
    }

    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing([
            'from' => today()->subDays(29)->toDateString(),
            'to' => today()->toDateString(),
            'mode' => 'live',
            'metric' => 'revenue',
        ]);
    }

    public function rules(): array
    {
        return [
            'from' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
            'to' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:today'],
            'mode' => 'required|string|in:live,test',
            'metric' => ['required', 'string', Rule::in(array_keys(AdminReports::METRICS))],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isEmpty() && $this->date('from')->diffInDays($this->date('to')) > 365) {
                $validator->errors()->add('to', 'اختر فترة لا تتجاوز 366 يومًا.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'from.*' => 'اختر تاريخ بداية صحيحًا.',
            'to.*' => 'اختر تاريخ نهاية من تاريخ البداية حتى اليوم.',
            'mode.*' => 'اختر وضع الدفع الفعلي أو التجريبي.',
            'metric.*' => 'اختر مؤشرًا صحيحًا.',
        ];
    }
}
