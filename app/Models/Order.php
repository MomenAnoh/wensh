<?php

namespace App\Models;

use App\Enums\ActivityCategory;
use App\Enums\OrderStatus;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'car_type_id',
    'from_address',
    'from_latitude',
    'from_longitude',
    'to_address',
    'to_latitude',
    'to_longitude',
    'type',
    'status',
    'scheduled_day',
    'scheduled_time',
    'payment_methods',
    'suggested_price',
    'discount',
    'app_fee',
    'price',
    'driver_price',
])]
class Order extends Model
{
    use LogsActivity;

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'scheduled_day' => 'date',
            'suggested_price' => 'decimal:2',
            'discount' => 'decimal:2',
            'app_fee' => 'decimal:2',
            'price' => 'decimal:2',
            'driver_price' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function carType(): BelongsTo
    {
        return $this->belongsTo(CarType::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(OrderOffer::class);
    }

    public function activityCategory(): ActivityCategory
    {
        return ActivityCategory::Orders;
    }

    protected function activityUpdateEvent(): string
    {
        return $this->wasChanged('status') ? 'status_changed' : 'updated';
    }
}
