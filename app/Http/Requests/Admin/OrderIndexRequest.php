<?php

namespace App\Http\Requests\Admin;

use App\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderIndexRequest extends FormRequest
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
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'type' => ['nullable', Rule::in(['normal', 'scheduled'])],
            'search' => ['nullable', 'string', 'max:100'],
            'car_type_id' => ['nullable', 'integer', Rule::exists('car_types', 'id')],
            'payment_method' => ['nullable', Rule::in(['cash', 'online'])],
            'offers' => ['nullable', Rule::in(['with', 'without', 'accepted'])],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'scheduled_from' => ['nullable', 'date_format:Y-m-d'],
            'scheduled_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:scheduled_from'],
            'price_min' => ['nullable', 'numeric', 'min:0'],
            'price_max' => ['nullable', 'numeric', 'min:0', 'gte:price_min'],
            'sort' => ['nullable', Rule::in(['latest', 'oldest', 'price_desc', 'price_asc', 'offers_desc'])],
            'per_page' => ['nullable', 'integer', Rule::in([15, 30, 50, 100])],
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return __('admin.orders.filters');
    }
}
