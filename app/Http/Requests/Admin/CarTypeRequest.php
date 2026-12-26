<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CarTypeRequest extends FormRequest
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
            'name_ar' => ['required', 'string', 'max:255', Rule::unique('car_types', 'name_ar')->ignore($this->route('carType'))],
            'name_en' => ['required', 'string', 'max:255', Rule::unique('car_types', 'name_en')->ignore($this->route('carType'))],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array{name_ar: string, name_en: string, is_active: bool}
     */
    public function attributesToSave(): array
    {
        return [
            'name_ar' => $this->validated('name_ar'),
            'name_en' => $this->validated('name_en'),
            'is_active' => $this->boolean('is_active'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return __('admin.car_types.fields');
    }
}
