<?php

namespace App\Http\Requests;

use App\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->is_active;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => PhoneNumber::normalize($this->input('phone'))]);
        }
    }

    public function rules(): array
    {
        $user = $this->user();
        $changed = $user->email !== $this->input('email') || $user->phone !== $this->input('phone', $user->phone);

        return [
            'name' => 'required|string|max:120',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'phone' => ['sometimes', $user->phone ? 'required' : 'nullable', 'string', PhoneNumber::FORMAT],
            'region' => 'nullable|string|max:100',
            'education_department' => 'nullable|string|max:150',
            'school' => 'nullable|string|max:150',
            'current_password' => [Rule::requiredIf($changed), 'nullable', 'string', 'current_password'],
        ];
    }
}
