<?php

namespace App\Repositories\User;

use App\Enums\OfferStatus;
use App\Enums\UserTypes;
use App\Events\OrderCreated;
use App\Models\Order;
use App\Models\OrderOffer;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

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

    /**
     * Every offer, whatever its status, exchanged between the order's user and one Wensh.
     *
     * The order's opening offer sent to every Wensh (no wensh_id) is not part of any negotiation.
     *
     * @return Builder<OrderOffer>
     */
    public function negotiationOffers(int $orderId, int $wenshId): Builder
    {
        return OrderOffer::query()
            ->with(['order', ...OrderOffer::partyRelations()])
            ->where('order_id', $orderId)
            ->where('wensh_id', $wenshId);
    }

    /**
     * Reject the pending offers of one user-Wensh negotiation on an order, so only the newest price stays open.
     *
     * The order's opening offer sent to every Wensh (no wensh_id) is not part of any negotiation and stays open.
     */
    public function rejectPendingNegotiationOffers(int $orderId, int $wenshId): void
    {
        OrderOffer::query()
            ->where('order_id', $orderId)
            ->where('wensh_id', $wenshId)
            ->where('status', OfferStatus::Pending)
            ->update(['status' => OfferStatus::Rejected]);
    }
}
