<?php

namespace App\Models;

use App\Enums\ActivityCategory;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

#[Fillable([
    'full_name',
    'phone_code',
    'phone',
    'email',
    'phone_verified_at',
    'password',
    'photo',
    'current_latitude',
    'current_longitude',
    'is_active',
    'is_veryfaied',
    'lisence_image',
    'lisensce_number',
    'truck_image',
    'truck_plate_number',
    'coverage_radius_km',
    'verification_status',
    'rejection_reason',
])]
#[Hidden(['password'])]
class Wensh extends Authenticatable implements JWTSubject
{
    use LogsActivity;

    protected function casts(): array
    {
        return [
            'current_latitude' => 'decimal:7',
            'current_longitude' => 'decimal:7',
            'is_active' => 'boolean',
            'is_veryfaied' => 'boolean',
            'phone_verified_at' => 'datetime',
            'coverage_radius_km' => 'integer',
            'password' => 'hashed',
        ];
    }

    public function getJWTIdentifier(): int|string
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [];
    }

    public function images(): HasMany
    {
        return $this->hasMany(WenshImage::class, 'wesh_id');
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(WenshRating::class);
    }

    /**
     * The average customer rating out of 5, or null before the first rating.
     *
     * Uses the value preloaded by OrderOffer::partyRelations() when there is one.
     */
    public function averageRating(): ?float
    {
        $average = array_key_exists('ratings_avg_rating', $this->attributes)
            ? $this->attributes['ratings_avg_rating']
            : $this->ratings()->avg('rating');

        return $average === null ? null : round((float) $average, 1);
    }

    public function activityCategory(): ActivityCategory
    {
        return ActivityCategory::Drivers;
    }

    protected function activityUpdateEvent(): string
    {
        return match (true) {
            $this->wasChanged('verification_status') => $this->verification_status,
            $this->wasChanged('lisence_image') => 'registered',
            default => 'updated',
        };
    }
}
