<?php

namespace App\Models;

use App\Enums\ActivityCategory;
use App\Enums\AudienceType;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['audience', 'name', 'description', 'sort_order', 'is_active'])]
class ComplaintType extends Model
{
    use LogsActivity;

    protected function casts(): array
    {
        return [
            'audience' => AudienceType::class,
            'name' => 'array',
            'description' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    public function activityCategory(): ActivityCategory
    {
        return ActivityCategory::Content;
    }
}
