<?php

namespace App\Repositories\User;

use App\Enums\OfferStatus;
use App\Enums\UserTypes;
use App\Events\OrderCreated;
use App\Models\Order;
use App\Models\OrderOffer;
use App\Models\User;

class OfferRepository
{
    public function createOffer(
        Order $order,
        User $user,
        float $driverPrice,
        OfferStatus $status,
    ): OrderOffer {
        $price = $order->price;
        $fees = $order->app_fee;

        $offer = OrderOffer::query()->create([
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'type' => $order->type,
            'made_from' => UserTypes::User,
            'price' => $price,
            'fees' => $fees,
            'driver_price' => round($driverPrice, 2),
            'status' => $status,
        ]);

        if ($status === OfferStatus::Pending) {
            OrderCreated::dispatch($offer);
        }

        return $offer;
    }
}
