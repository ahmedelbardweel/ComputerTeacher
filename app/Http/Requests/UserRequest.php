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
        if (! $this->user()->can('manage-users')) {
            return false;
        }
        $target = $this->route('user');
        if (! $target) {
            return true;
        }
        if ($target->role === Role::Owner) {
            return false;
        }

        return $this->user()->role === Role::Owner || $target->role === Role::Teacher;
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
        $roleRule = $this->user()->role === Role::Owner
            ? Rule::enum(Role::class)->except(Role::Owner)
            : Rule::in([Role::Teacher->value]);

        return [
            'name' => 'required|string|max:120',
            'phone' => ['nullable', 'string', PhoneNumber::FORMAT],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($this->route('user'))],
            'password' => [$this->isMethod('post') ? 'required' : 'nullable', 'string', 'min:12', 'max:72', 'confirmed'],
            'role' => ['required', $roleRule],
            'is_active' => 'required|boolean',
        ];
    }
}
