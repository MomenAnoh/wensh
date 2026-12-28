<?php

namespace App\Models;

use App\Enums\ActivityCategory;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_id', 'wensh_id', 'user_id', 'rating', 'comment'])]
class WenshRating extends Model
{
    use LogsActivity;

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function wensh(): BelongsTo
    {
        return $this->belongsTo(Wensh::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function activityCategory(): ActivityCategory
    {
        return ActivityCategory::Drivers;
    }
}
