<?php

namespace App\Http\Requests;

use App\PhoneNumber;
use App\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-users') && $this->route('user')?->role !== Role::Owner;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => PhoneNumber::normalize($this->input('phone'))]);
        }
        if (is_string($this->email)) {
            $this->merge(['email' => Str::lower($this->email)]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:120',
            'phone' => ['nullable', 'string', PhoneNumber::FORMAT],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($this->route('user'))],
            'password' => [$this->isMethod('post') ? 'required' : 'nullable', 'string', 'min:12', 'max:72', 'confirmed'],
            'role' => ['required', Rule::enum(Role::class)->except(Role::Owner)],
            'is_active' => 'required|boolean',
        ];
    }
}
