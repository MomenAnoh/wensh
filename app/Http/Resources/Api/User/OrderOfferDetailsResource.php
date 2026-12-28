<?php

namespace App\Http\Resources\Api\User;

use App\Http\Resources\Api\OfferUserResource;
use App\Http\Resources\Api\OfferWenshResource;
use App\Models\OrderOffer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin OrderOffer
 */
class OrderOfferDetailsResource extends JsonResource
{
    public function __construct(OrderOffer $resource, private readonly float $distanceKm)
    {
        parent::__construct($resource);
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $order = $this->order;
        $isScheduled = $order->type === 'scheduled';
        $price = (float) $this->price;
        $feePercentage = (float) $this->fees;

        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'status' => $this->status,
            'made_from' => $this->made_from,
            'wensh_id' => $this->wensh_id,
            'user' => OfferUserResource::make($this->user),
            'wensh' => OfferWenshResource::make($this->wensh),
            'order_status' => $order->status,
            'type' => $order->type,
            'is_scheduled' => $isScheduled,
            'schedule' => $isScheduled
                ? [
                    'day' => $order->scheduled_day?->toDateString(),
                    'time' => $order->scheduled_time !== null ? substr($order->scheduled_time, 0, 5) : null,
                ]
                : __('api.orders.instant'),
            'from' => [
                'address' => $order->from_address,
                'latitude' => $order->from_latitude,
                'longitude' => $order->from_longitude,
            ],
            'to' => [
                'address' => $order->to_address,
                'latitude' => $order->to_latitude,
                'longitude' => $order->to_longitude,
            ],
            'distance_km' => round($this->distanceKm, 2),
            'client_price' => floatval($this->price),
            'app_fee_percentage' => floatval($this->fees),
            'app_fee_amount' => round($price * $feePercentage / 100, 2),
            'driver_price' => floatval($this->driver_price),
            'created_at' => $this->created_at,
        ];
    }
}
