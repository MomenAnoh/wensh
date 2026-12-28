<?php

namespace App\Models;

use App\Enums\ActivityCategory;
use App\Enums\OfferStatus;
use App\Enums\UserTypes;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_id', 'type', 'made_from', 'price', 'fees', 'driver_price', 'status', 'user_id', 'wensh_id'])]
class OrderOffer extends Model
{
    use LogsActivity;

    /**
     * The customer and the driver of the offer, with everything their API summaries need.
     *
     * @return array<int|string, mixed>
     */
    public static function partyRelations(): array
    {
        return [
            'user:id,name,profile_photo_path',
            'wensh' => fn ($query) => $query->withAvg('ratings', 'rating'),
        ];
    }

    protected function casts(): array
    {
        return [
            'made_from' => UserTypes::class,
            'price' => 'decimal:2',
            'fees' => 'decimal:2',
            'driver_price' => 'decimal:2',
            'status' => OfferStatus::class,
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wensh(): BelongsTo
    {
        return $this->belongsTo(Wensh::class);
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
