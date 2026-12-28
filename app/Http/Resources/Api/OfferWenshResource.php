<?php

namespace App\Http\Resources\Api;

use App\Models\Wensh;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * The driver as shown next to an offer.
 *
 * @mixin Wensh
 */
class OfferWenshResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->full_name,
            'photo_url' => $this->photo === null ? null : Storage::disk('public')->url($this->photo),
            'rating' => $this->averageRating(),
        ];
    }
}
