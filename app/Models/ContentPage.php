<?php

namespace App\Models;

use App\Enums\AudienceType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['audience', 'slug', 'content'])]
class ContentPage extends Model
{
    protected function casts(): array
    {
        return [
            'audience' => AudienceType::class,
            'content' => 'array',
        ];
    }
}
