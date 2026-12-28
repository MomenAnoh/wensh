<?php

namespace App\Services;

use App\Enums\OfferStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderOffer;
use App\Models\WenshRating;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Closes an accepted order in two steps: the driver reports it done, then the customer confirms.
 */
class OrderCompletionService
{
    /**
     * @return OrderOffer|null null when the offer is not an accepted one
     */
    public function request(int $offerId, int $wenshId): ?OrderOffer
    {
        return $this->transition(
            OrderOffer::query()->whereKey($offerId)->where('wensh_id', $wenshId),
            fn (OrderOffer $offer, Order $order): bool => $offer->status === OfferStatus::Accepted
                && in_array($order->status, [OrderStatus::Accepted, OrderStatus::InWay], true),
            function (OrderOffer $offer, Order $order): void {
                $offer->update(['status' => OfferStatus::PendingUserCompletion]);
                $order->update(['status' => OrderStatus::PendingUserCompletion]);
            },
        );
    }

    /**
     * @return OrderOffer|null null when the driver has not reported the job as done
     */
    public function confirm(int $offerId, int $userId, ?int $rating = null, ?string $comment = null): ?OrderOffer
    {
        return $this->transition(
            OrderOffer::query()
                ->whereKey($offerId)
                ->whereHas('order', fn (Builder $query) => $query->where('user_id', $userId)),
            fn (OrderOffer $offer, Order $order): bool => $offer->status === OfferStatus::PendingUserCompletion
                && $order->status === OrderStatus::PendingUserCompletion,
            function (OrderOffer $offer, Order $order) use ($userId, $rating, $comment): void {
                $offer->update(['status' => OfferStatus::Completed]);
                $order->update(['status' => OrderStatus::Completed]);

                if ($rating !== null) {
                    WenshRating::query()->create([
                        'order_id' => $order->id,
                        'wensh_id' => $offer->wensh_id,
                        'user_id' => $userId,
                        'rating' => $rating,
                        'comment' => $comment,
                    ]);
                }
            },
        );
    }

    /**
     * Apply a status change to a locked offer and its locked order, or fail with 404 when the offer is not found.
     *
     * @param  Builder<OrderOffer>  $offerQuery
     * @param  Closure(OrderOffer, Order): bool  $isAllowed
     * @param  Closure(OrderOffer, Order): void  $apply
     */
    private function transition(Builder $offerQuery, Closure $isAllowed, Closure $apply): ?OrderOffer
    {
        return DB::transaction(function () use ($offerQuery, $isAllowed, $apply): ?OrderOffer {
            $offer = $offerQuery->lockForUpdate()->firstOrFail();
            $order = $offer->order()->lockForUpdate()->firstOrFail();

            if (! $isAllowed($offer, $order)) {
                return null;
            }

            $apply($offer, $order);

            return $offer->fresh('order');
        });
    }
}
