<?php

namespace App\Http\Requests\Api\Driver;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyOtpRequest extends FormRequest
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
     */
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
