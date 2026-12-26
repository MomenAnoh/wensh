<?php

namespace App\Models;

use App\Enums\ActivityCategory;
use App\Models\Concerns\LogsActivity;
use Database\Factories\CountryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name_ar', 'name_en', 'phone_code', 'logo', 'is_active'])]
class Country extends Model
{
    /** @use HasFactory<CountryFactory> */
    use HasFactory, LogsActivity;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<Country>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function logoUrl(): ?string
    {
        return $this->logo === null ? null : Storage::disk('public')->url($this->logo);
    }

    public function isInUse(): bool
    {
        return User::withTrashed()->where('phone_code', $this->phone_code)->exists()
            || Wensh::query()->where('phone_code', $this->phone_code)->exists();
    }

    public function activityCategory(): ActivityCategory
    {
        return ActivityCategory::Countries;
    }
}
