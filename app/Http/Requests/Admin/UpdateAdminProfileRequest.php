<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAdminProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('admins', 'email')->ignore($this->user('admin'))],
            'email_password' => [
                Rule::requiredIf($this->input('email') !== mb_strtolower($this->user('admin')->email)),
                'nullable',
                'current_password:admin',
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower($this->string('email')->trim()->toString())]);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return __('admin.profile.fields');
    }
}
