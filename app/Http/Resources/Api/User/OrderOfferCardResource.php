<?php

namespace App\Http\Resources\Api\User;

use App\Models\OrderOffer;
use App\Services\User\OrderService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * A Wensh offer as shown on the user's offers list card.
 *
 * @mixin OrderOffer
 */
class OrderOfferCardResource extends JsonResource
{
    /**
     * Average truck speed in km/h used to estimate the arrival time.
     */
    private const AVERAGE_SPEED_KM_PER_HOUR = 30;

    public function __construct(OrderOffer $resource, private readonly OrderService $orderService)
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
        $wensh = $this->wensh;
        $distanceKm = $this->distanceFromPickupKm();

        return [
            'id' => $this->id,
            'price' => (float) $this->price,
            'price_difference' => round((float) $this->price - (float) $order->price, 2),
            'wensh' => [
                'id' => $wensh?->id,
                'name' => $wensh?->full_name,
                'photo_url' => $wensh?->photo === null ? null : Storage::disk('public')->url($wensh->photo),
                'rating' => $wensh?->averageRating(),
                'plate_number' => $wensh?->truck_plate_number,
            ],
            'distance_km' => $distanceKm === null ? null : round($distanceKm, 1),
            'arrival_minutes' => $distanceKm === null
                ? null
                : (int) max(1, ceil($distanceKm / self::AVERAGE_SPEED_KM_PER_HOUR * 60)),
        ];
    }

    /**
     * Distance between the Wensh's current location and the order's pickup point.
     */
    private function distanceFromPickupKm(): ?float
    {
        $wensh = $this->wensh;

        if ($wensh?->current_latitude === null || $wensh->current_longitude === null) {
            return null;
        }

        return $this->orderService->calculateDistance(
            (float) $wensh->current_latitude,
            (float) $wensh->current_longitude,
            (float) $this->order->from_latitude,
            (float) $this->order->from_longitude,
        );
    }
}
