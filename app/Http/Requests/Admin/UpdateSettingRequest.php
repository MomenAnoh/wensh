<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingRequest extends FormRequest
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
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'app_name_ar' => ['nullable', 'string', 'max:255'],
            'app_name_en' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'splash_screen' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'remove_logo' => ['sometimes', 'boolean'],
            'remove_splash_screen' => ['sometimes', 'boolean'],
            'primary_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'app_fee' => ['required', 'numeric', 'min:0', 'max:100'],
            'km_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'cancel_fee' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'min_allowed_time_for_cancel' => ['required', 'integer', 'min:0', 'max:100000'],
            'support_phone' => ['nullable', 'string', 'max:30'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
            'android_store_url' => ['nullable', 'url', 'max:255'],
            'ios_store_url' => ['nullable', 'url', 'max:255'],
            'min_android_version' => ['nullable', 'string', 'max:20', 'regex:/^\d+(\.\d+){0,3}$/'],
            'min_ios_version' => ['nullable', 'string', 'max:20', 'regex:/^\d+(\.\d+){0,3}$/'],
            'force_update' => ['sometimes', 'boolean'],
            'maintenance_mode' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Get custom attribute names for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return collect(array_keys($this->rules()))
            ->mapWithKeys(fn (string $field): array => [$field => __('admin.app_settings.fields.'.$field)])
            ->all();
    }
}
