<?php

namespace App\Http\Requests\Api\User\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone_code' => ['required', 'string', Rule::exists('countries', 'phone_code')->where('is_active', true)],
            'phone' => ['required', 'string', 'regex:/^\d{7,15}$/'],
            'code' => ['required', 'string', 'digits:6'],
        ];
    }

    public function attributes(): array
    {
        return [
            'phone_code' => __('api.attributes.phone_code'),
            'phone' => __('api.attributes.phone'),
            'code' => __('api.attributes.code'),
        ];
    }
}
