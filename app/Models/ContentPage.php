<?php

namespace App\Models;

use App\Enums\ActivityCategory;
use App\Enums\AudienceType;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['audience', 'slug', 'content'])]
class ContentPage extends Model
{
    use LogsActivity;

    protected function casts(): array
    {
        return [
            'audience' => AudienceType::class,
            'content' => 'array',
        ];
    }

    public function activityCategory(): ActivityCategory
    {
        return ActivityCategory::Content;
    }
}
