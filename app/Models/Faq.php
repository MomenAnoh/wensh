<?php

namespace App\Models;

use App\Enums\AudienceType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['audience', 'question', 'answer', 'sort_order'])]
class Faq extends Model
{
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
}
