<?php

namespace App\Models;

use App\Enums\ActivityCategory;
use App\Enums\ServicePlaceType;
use App\Models\Concerns\LogsActivity;
use Database\Factories\ServicePlaceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A gas station, mechanic or tire shop shown on the map.
 */
#[Fillable(['type', 'name_ar', 'name_en', 'address', 'latitude', 'longitude', 'is_active'])]
class ServicePlace extends Model
{
    /** @use HasFactory<ServicePlaceFactory> */
    use HasFactory, LogsActivity;

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'type' => ServicePlaceType::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<ServicePlace>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<ServicePlace>  $query
     */
    public function scopeOfType(Builder $query, ServicePlaceType $type): void
    {
        $query->where('type', $type);
    }

    public function activityCategory(): ActivityCategory
    {
        return ActivityCategory::ServicePlaces;
    }
}
