<?php

namespace App\Http\Requests\Admin;

use App\Models\Country;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CountryRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Country|null $country */
        $country = $this->route('country');

        return [
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['required', 'string', 'max:255'],
            'phone_code' => [
                'required',
                'string',
                'regex:/^\+[1-9]\d{0,3}$/',
                Rule::unique('countries', 'phone_code')->ignore($country),
            ],
            'logo' => [$country === null ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name_ar' => __('admin.countries.fields.name_ar'),
            'name_en' => __('admin.countries.fields.name_en'),
            'phone_code' => __('admin.countries.fields.phone_code'),
            'logo' => __('admin.countries.fields.logo'),
            'is_active' => __('admin.countries.fields.is_active'),
        ];
    }
}
