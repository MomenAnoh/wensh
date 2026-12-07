<?php

namespace App\Http\Controllers\Api\User;

use App\Enums\OfferStatus;
use App\Enums\OrderStatus;
use App\Enums\UserTypes;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\User\Order\StoreCounterOfferRequest;
use App\Http\Resources\Api\User\OrderOfferCardResource;
use App\Http\Resources\Api\User\OrderOfferResource;
use App\Models\Order;
use App\Models\OrderOffer;
use App\Services\OfferAcceptanceService;
use App\Services\User\EmitOrderService;
use App\Services\User\OrderService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderOfferController extends Controller
{
    /**
     * List the Wensh (driver) offers on one of the authenticated user's orders.
     */
    public function index(Request $request, int $order, OrderService $orderService): JsonResponse
    {
        $order = Order::query()
            ->whereKey($order)
            ->where('user_id', $request->user('api')->getKey())
            ->firstOrFail();

        $perPage = min(max($request->integer('per_page', 15), 1), 50);
        $offers = $order->offers()
            ->with(['order', 'wensh'])
            ->where('made_from', UserTypes::Wensh)
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage)
            ->appends(['per_page' => $perPage])
            ->through(fn (OrderOffer $offer): OrderOfferCardResource => new OrderOfferCardResource($offer, $orderService));

        return ApiResponse::success(
            __('api.orders.offers_loaded'),
            OrderOfferCardResource::collection($offers)->response()->getData(true),
        );
    }

    public function storeCounterOffer(
        StoreCounterOfferRequest $request,
        EmitOrderService $emitOrderService,
    ): JsonResponse {
        $data = $request->validated();
        $userId = $request->user('api')->id;

        $offer = DB::transaction(function () use ($data, $userId): ?OrderOffer {
            $order = Order::query()
                ->whereKey($data['order_id'])
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($order->status !== OrderStatus::Pending) {
                return null;
            }

            $driverOffer = $order->offers()
                ->where('made_from', UserTypes::Wensh)
                ->orderByDesc('id')
                ->first();

            if ($driverOffer?->wensh_id === null) {
                return null;
            }

            $price = (float) $data['price'];
            $feePercentage = (float) $order->app_fee;
            $driverPrice = round($price + ($price * $feePercentage / 100), 2);

            return OrderOffer::query()->create([
                'order_id' => $order->id,
                'type' => $order->type,
                'made_from' => UserTypes::User,
                'price' => $price,
                'fees' => $feePercentage,
                'driver_price' => $driverPrice,
                'status' => OfferStatus::Pending,
                'user_id' => $userId,
                'wensh_id' => $driverOffer->wensh_id,
            ]);
        });

        if ($offer === null) {
            return ApiResponse::error(__('api.errors.request_failed'), 422);
        }

        $emitOrderService->emitOfferToWensh($offer);

        return ApiResponse::success(
            __('api.orders.counter_offer_sent'),
            OrderOfferResource::make($offer)->resolve($request),
            201,
        );
    }

    public function accept(
        Request $request,
        int $offer,
        EmitOrderService $emitOrderService,
        OfferAcceptanceService $offerAcceptanceService,
    ): JsonResponse {
        $userId = $request->user('api')->getKey();

        $acceptedOffer = DB::transaction(function () use ($offer, $userId, $offerAcceptanceService): ?OrderOffer {
            $lockedOffer = $this->findUserOfferForUpdate($offer, $userId);
            $order = $lockedOffer->order()->lockForUpdate()->firstOrFail();

            if (
                $lockedOffer->made_from !== UserTypes::Wensh ||
                $lockedOffer->wensh_id === null ||
                $lockedOffer->status !== OfferStatus::Pending ||
                $order->status !== OrderStatus::Pending
            ) {
                return null;
            }

            return $offerAcceptanceService->accept($lockedOffer, $order);
        });

        if ($acceptedOffer === null) {
            return ApiResponse::error(__('api.errors.request_failed'), 422);
        }

        $emitOrderService->emitOfferAcceptedToWensh($acceptedOffer);

        return ApiResponse::success(
            $acceptedOffer->status === OfferStatus::Accepted
                ? __('api.orders.accepted')
                : __('api.orders.accepted_pending_payment'),
            $offerAcceptanceService->summary($acceptedOffer),
        );
    }

    public function pay(
        Request $request,
        int $offer,
        EmitOrderService $emitOrderService,
        OfferAcceptanceService $offerAcceptanceService,
    ): JsonResponse {
        $userId = $request->user('api')->getKey();

        $paidOffer = DB::transaction(function () use ($offer, $userId, $offerAcceptanceService): ?OrderOffer {
            $lockedOffer = $this->findUserOfferForUpdate($offer, $userId);
            $order = $lockedOffer->order()->lockForUpdate()->firstOrFail();

            if (
                $lockedOffer->status !== OfferStatus::PendingForPayed ||
                $order->status !== OrderStatus::PendingForPayed
            ) {
                return null;
            }

            return $offerAcceptanceService->markAsPaid($lockedOffer, $order);
        });

        if ($paidOffer === null) {
            return ApiResponse::error(__('api.errors.request_failed'), 422);
        }

        if ($paidOffer->wensh_id !== null) {
            $emitOrderService->emitOfferAcceptedToWensh($paidOffer);
        }

        return ApiResponse::success(
            __('api.orders.paid'),
            $offerAcceptanceService->summary($paidOffer),
        );
    }

    /**
     * Lock an offer whose order belongs to the given user, or fail with 404.
     */
    private function findUserOfferForUpdate(int $offerId, int $userId): OrderOffer
    {
        return OrderOffer::query()
            ->whereKey($offerId)
            ->whereHas('order', function (Builder $query) use ($userId): void {
                $query->where('user_id', $userId);
            })
            ->lockForUpdate()
            ->firstOrFail();
    }
}
