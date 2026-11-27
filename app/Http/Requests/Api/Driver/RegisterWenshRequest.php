<?php

namespace App\Http\Requests\Api\Driver;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterWenshRequest extends FormRequest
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
            'phone_code' => ['required', 'string', 'regex:/^\+[1-9]\d{0,3}$/'],
            'phone' => [
                'required',
                'string',
                'regex:/^\d{7,15}$/',
                Rule::unique('wenshes', 'phone')->where(fn ($query) => $query->where('phone_code', $this->input('phone_code'))),
            ],
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:wenshes,email'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'extensions:jpg,jpeg,png', 'max:5120'],
            'license_image' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'extensions:jpg,jpeg,png,pdf', 'max:5120'],
            'truck_plate_number' => ['required', 'string', 'max:100'],
            'truck_image' => ['required', 'image', 'mimes:jpg,jpeg,png', 'extensions:jpg,jpeg,png', 'max:5120'],
            'coverage_radius_km' => ['required', 'integer', 'min:1', 'max:400'],
        ];
    }

    public function attributes(): array
    {
        return [
            'phone_code' => __('api.attributes.phone_code'),
            'phone' => __('api.attributes.phone'),
            'full_name' => __('api.attributes.name'),
            'email' => __('api.attributes.email'),
            'photo' => __('api.attributes.profile_photo'),
            'license_image' => __('api.driver.attributes.license_image'),
            'truck_plate_number' => __('api.driver.attributes.truck_plate_number'),
            'truck_image' => __('api.driver.attributes.truck_image'),
            'coverage_radius_km' => __('api.driver.attributes.coverage_radius_km'),
        ];
    }
}
