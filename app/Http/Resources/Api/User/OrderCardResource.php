<?php

namespace App\Http\Resources\Api\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderCardResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'price' => $this->driver_price,
            'date' => ($this->scheduled_day ?? $this->created_at)->toDateString(),
            'time' => $this->scheduled_time !== null
                ? substr($this->scheduled_time, 0, 5)
                : $this->created_at->format('H:i'),
            'from_address' => $this->from_address,
            'to_address' => $this->to_address,
        ];
    }
}
