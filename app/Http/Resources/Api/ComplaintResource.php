<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ComplaintResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = app()->getLocale();

        return [
            'id' => $this->id,
            'complaint_type' => [
                'id' => $this->complaintType->id,
                'name' => $this->complaintType->name[$locale] ?? $this->complaintType->name['en'] ?? '',
            ],
            'description' => $this->description,
            'image' => $this->image === null ? null : Storage::disk('public')->url($this->image),
            'status' => $this->status,
            'created_at' => $this->created_at,
        ];
    }
}
