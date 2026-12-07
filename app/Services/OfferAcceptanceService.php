<?php

namespace App\Services;

use App\Enums\OfferStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderOffer;

class OfferAcceptanceService
{
    /**
     * Accept a locked offer for its locked order and reject the order's other pending offers.
     *
     * Cash orders are accepted immediately; other payment methods wait for payment.
     */
    public function accept(OrderOffer $offer, Order $order, ?int $wenshId = null): OrderOffer
    {
        $isCash = $order->payment_methods === 'cash';

        $offer->update([
            'status' => $isCash ? OfferStatus::Accepted : OfferStatus::PendingForPayed,
            'wensh_id' => $wenshId ?? $offer->wensh_id,
        ]);
        $order->update([
            'status' => $isCash ? OrderStatus::Accepted : OrderStatus::PendingForPayed,
            'price' => $offer->price,
            'app_fee' => $offer->fees,
            'driver_price' => $offer->driver_price,
        ]);

        OrderOffer::query()
            ->where('order_id', $order->id)
            ->whereKeyNot($offer->getKey())
            ->where('status', OfferStatus::Pending)
            ->update(['status' => OfferStatus::Rejected]);

        return $offer->fresh('order');
    }

    /**
     * Mark a locked offer and its locked order, both awaiting payment, as paid and accepted.
     */
    public function markAsPaid(OrderOffer $offer, Order $order): OrderOffer
    {
        $offer->update(['status' => OfferStatus::Accepted]);
        $order->update(['status' => OrderStatus::Accepted]);

        return $offer->fresh('order');
    }

    /**
     * @return array{offer_id: int, order_id: int, offer_status: OfferStatus, order_status: OrderStatus, price: string, fees: string, driver_price: string, payment_methods: string}
     */
    public function summary(OrderOffer $offer): array
    {
        return [
            'offer_id' => $offer->id,
            'order_id' => $offer->order_id,
            'offer_status' => $offer->status,
            'order_status' => $offer->order->status,
            'price' => $offer->price,
            'fees' => $offer->fees,
            'driver_price' => $offer->driver_price,
            'payment_methods' => $offer->order->payment_methods,
        ];
    }
}
