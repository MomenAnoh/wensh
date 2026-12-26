<?php

namespace App\Models;

use App\Enums\ActivityCategory;
use App\Enums\AudienceType;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['audience', 'question', 'answer', 'sort_order'])]
class Faq extends Model
{
    use LogsActivity;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'audience' => AudienceType::class,
            'question' => 'array',
            'answer' => 'array',
            'sort_order' => 'integer',
        ];
    }

    public function activityCategory(): ActivityCategory
    {
        return ActivityCategory::Content;
    }
}
