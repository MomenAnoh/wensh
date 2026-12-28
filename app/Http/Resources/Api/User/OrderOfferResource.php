<?php

namespace App\Http\Resources\Api\User;

use App\Http\Resources\Api\OfferUserResource;
use App\Http\Resources\Api\OfferWenshResource;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderOfferResource extends JsonResource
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
            'order_id' => $this->order_id,
            'type' => $this->type,
            'schedule_day' => $this->type === 'scheduled'
                ? Carbon::parse($this->order->scheduled_day)->format('Y-m-d')
                : null,

            'schedule_time' => $this->type === 'scheduled'
                ? Carbon::parse($this->order->scheduled_time)->format('H:i:s')
                : null,
            'made_from' => $this->made_from,
            'price' => $this->price,
            'fees' => $this->fees,
            'driver_price' => $this->driver_price,
            'status' => $this->status,
            'user_id' => $this->user_id,
            'wensh_id' => $this->wensh_id,
            'user' => OfferUserResource::make($this->user),
            'wensh' => OfferWenshResource::make($this->wensh),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
