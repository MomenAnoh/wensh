<?php

namespace App\Models;

use App\Enums\ActivityCategory;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'app_name_ar',
    'app_name_en',
    'app_fee',
    'km_price',
    'logo',
    'splash_screen',
    'primary_color',
    'min_allowed_time_for_cancel',
    'cancel_fee',
    'support_phone',
    'support_email',
    'whatsapp_number',
    'android_store_url',
    'ios_store_url',
    'min_android_version',
    'min_ios_version',
    'force_update',
    'maintenance_mode',
])]
class Setting extends Model
{
    use LogsActivity;

    /**
     * Get the single application settings record, creating an unsaved instance when none exists.
     */
    public static function current(): self
    {
        return self::query()->first() ?? new self([
            'app_fee' => 0,
            'km_price' => 0,
            'min_allowed_time_for_cancel' => 0,
            'cancel_fee' => 0,
            'force_update' => false,
            'maintenance_mode' => false,
        ]);
    }

    protected function casts(): array
    {
        return [
            'app_fee' => 'decimal:2',
            'km_price' => 'decimal:2',
            'min_allowed_time_for_cancel' => 'integer',
            'cancel_fee' => 'decimal:2',
            'force_update' => 'boolean',
            'maintenance_mode' => 'boolean',
        ];
    }

    public function activityCategory(): ActivityCategory
    {
        return ActivityCategory::Settings;
    }
}
