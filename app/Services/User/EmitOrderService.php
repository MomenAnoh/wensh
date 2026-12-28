<?php

namespace App\Services\User;

use App\Http\Resources\Api\OfferUserResource;
use App\Http\Resources\Api\OfferWenshResource;
use App\Models\OrderOffer;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class EmitOrderService
{
    /**
     * @return array<string, mixed>
     */
    public function emitOffer(OrderOffer $offer): array
    {
        return $this->send(['wensh_ids' => [1, 2]], 'receive_offer', 'My Offer', $offer);
    }

    /**
     * @return array<string, mixed>
     */
    public function emitOfferAccepted(OrderOffer $offer): array
    {
        return $this->send(['room' => 'user_'.$offer->user_id], 'offer_accepted', 'Offer Accepted', $offer);
    }

    /**
     * @return array<string, mixed>
     */
    public function emitOfferToUser(OrderOffer $offer): array
    {
        return $this->send(['room' => 'user_'.$offer->user_id], 'receive_offer', 'New Driver Offer', $offer);
    }

    /**
     * @return array<string, mixed>
     */
    public function emitOfferToWensh(OrderOffer $offer): array
    {
        return $this->send(['room' => 'wensh_'.$offer->wensh_id], 'receive_offer', 'New User Offer', $offer);
    }

    /**
     * @return array<string, mixed>
     */
    public function emitOfferAcceptedToWensh(OrderOffer $offer): array
    {
        return $this->send(['room' => 'wensh_'.$offer->wensh_id], 'offer_accepted', 'Offer Accepted', $offer);
    }

    /**
     * @return array<string, mixed>
     */
    public function emitCompletionRequestedToUser(OrderOffer $offer): array
    {
        return $this->send(['room' => 'user_'.$offer->user_id], 'completion_requested', 'Completion Requested', $offer);
    }

    /**
     * @return array<string, mixed>
     */
    public function emitOrderCompletedToWensh(OrderOffer $offer): array
    {
        return $this->send(['room' => 'wensh_'.$offer->wensh_id], 'order_completed', 'Order Completed', $offer);
    }

    /**
     * The change is already saved when it is broadcast, so an unreachable socket server is reported, not thrown.
     *
     * @param  array{room: string}|array{wensh_ids: list<int>}  $target
     * @return array<string, mixed>
     */
    private function send(array $target, string $event, string $title, OrderOffer $offer): array
    {
        try {
            return Http::withToken(config('services.node.secret'))
                ->post(config('services.node.url').'/send-event', [
                    ...$target,
                    'event' => $event,
                    'data' => [
                        'offer' => $title,
                        'offer_data' => $this->offerData($offer),
                    ],
                ])
                ->json() ?? [];
        } catch (ConnectionException $exception) {
            report($exception);

            return [];
        }
    }

    /**
     * The offer with short summaries of both parties, never their full records.
     *
     * @return array<string, mixed>
     */
    private function offerData(OrderOffer $offer): array
    {
        $offer->loadMissing(OrderOffer::partyRelations());

        return [
            ...$offer->toArray(),
            'user' => $offer->user === null ? null : OfferUserResource::make($offer->user)->resolve(),
            'wensh' => $offer->wensh === null ? null : OfferWenshResource::make($offer->wensh)->resolve(),
        ];
    }
}
