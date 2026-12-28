<?php

namespace App\Http\Controllers\Api\Driver;

use App\Enums\OfferStatus;
use App\Enums\OrderStatus;
use App\Enums\UserTypes;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Driver\StoreOrderOfferRequest;
use App\Http\Resources\Api\User\OrderOfferDetailsResource;
use App\Http\Resources\Api\User\OrderOfferResource;
use App\Models\Order;
use App\Models\OrderOffer;
use App\Repositories\User\OfferRepository;
use App\Services\OfferAcceptanceService;
use App\Services\OrderCompletionService;
use App\Services\User\EmitOrderService;
use App\Services\User\OrderService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderOfferController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'filter' => ['sometimes', 'string', Rule::in([
                OrderStatus::Completed->value,
                OrderStatus::Cancelled->value,
            ])],
        ]);
        $filter = $validated['filter'] ?? null;
        $offersQuery = OrderOffer::query()
            ->where('wensh_id', $request->user('wensh')->id);

        if ($filter !== null) {
            $offersQuery->whereHas('order', function (Builder $query) use ($filter): void {
                $query->where('status', $filter);
            });
        }

        return $this->respondWithOffers(
            $request,
            $offersQuery,
            $filter === null ? [] : ['filter' => $filter],
        );
    }

    public function all(Request $request): JsonResponse
    {
        return $this->respondWithOffers(
            $request,
            OrderOffer::query()
        );
    }

    public function show(Request $request, int $offer, OrderService $orderService): JsonResponse
    {
        $wenshId = $request->user('wensh')->getKey();
        $offer = OrderOffer::query()
            ->with(['order', ...OrderOffer::partyRelations()])
            ->where(function (Builder $query) use ($wenshId): void {
                $query->where('wensh_id', $wenshId)
                    ->orWhereNull('wensh_id');
            })
            ->findOrFail($offer);

        $order = $offer->order;
        $distanceKm = $orderService->calculateDistance(
            (float) $order->from_latitude,
            (float) $order->from_longitude,
            (float) $order->to_latitude,
            (float) $order->to_longitude,
        );

        return ApiResponse::success(
            __('api.orders.offer_loaded'),
            (new OrderOfferDetailsResource($offer, $distanceKm))->resolve($request),
        );
    }

    /**
     * List the offers exchanged between the authenticated Wensh and the order's user.
     */
    public function negotiation(Request $request, int $order, OfferRepository $offerRepository): JsonResponse
    {
        $order = Order::query()->findOrFail($order);

        return $this->respondWithOffers(
            $request,
            $offerRepository->negotiationOffers($order->id, $request->user('wensh')->getKey()),
        );
    }

    /**
     * @param  array<string, string>  $queryParameters
     */
    private function respondWithOffers(
        Request $request,
        Builder $offersQuery,
        array $queryParameters = [],
    ): JsonResponse {
        $perPage = min(max($request->integer('per_page', 15), 1), 50);
        $offers = $offersQuery
            ->with(['order', ...OrderOffer::partyRelations()])
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage)
            ->appends(['per_page' => $perPage, ...$queryParameters]);

        return ApiResponse::success(
            __('api.orders.offers_loaded'),
            OrderOfferResource::collection($offers)->response()->getData(true),
        );
    }

    /**
     * Send a price to the order's user; it replaces this Wensh's previous open price in the negotiation.
     */
    public function store(
        StoreOrderOfferRequest $request,
        EmitOrderService $emitOrderService,
        OfferRepository $offerRepository,
    ): JsonResponse {
        $data = $request->validated();
        $wenshId = $request->user('wensh')->id;

        $offer = DB::transaction(function () use ($data, $wenshId, $offerRepository): ?OrderOffer {
            $order = Order::query()
                ->whereKey($data['order_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($order->status !== OrderStatus::Pending) {
                return null;
            }

            $price = (float) $data['price'];
            $feePercentage = (float) $order->app_fee;
            $driverPrice = round($price + ($price * $feePercentage / 100), 2);

            $offerRepository->rejectPendingNegotiationOffers($order->id, $wenshId);

            return OrderOffer::query()->create([
                'order_id' => $order->id,
                'type' => $order->type,
                'made_from' => UserTypes::Wensh,
                'price' => $price,
                'fees' => $feePercentage,
                'driver_price' => $driverPrice,
                'status' => OfferStatus::Pending,
                'user_id' => $order->user_id,
                'wensh_id' => $wenshId,
            ]);
        });

        if ($offer === null) {
            return ApiResponse::error(__('api.errors.request_failed'), 422);
        }

        $emitOrderService->emitOfferToUser($offer);

        return ApiResponse::success(
            __('api.orders.offer_sent'),
            OrderOfferResource::make($offer)->resolve($request),
            201,
        );
    }

    public function accept(
        OrderOffer $offer,
        EmitOrderService $emitOrderService,
        OfferAcceptanceService $offerAcceptanceService,
    ): JsonResponse {
        $wenshId = auth('wensh')->id();

        $acceptedOffer = DB::transaction(function () use ($offer, $wenshId, $offerAcceptanceService): ?OrderOffer {
            $lockedOffer = OrderOffer::query()
                ->whereKey($offer->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $order = $lockedOffer->order()->lockForUpdate()->firstOrFail();

            if (
                $lockedOffer->made_from !== UserTypes::User ||
                $lockedOffer->status !== OfferStatus::Pending ||
                $order->status !== OrderStatus::Pending ||
                ($lockedOffer->wensh_id !== null && $lockedOffer->wensh_id !== $wenshId)
            ) {
                return null;
            }

            return $offerAcceptanceService->accept($lockedOffer, $order, $wenshId);
        });

        if ($acceptedOffer === null) {
            return ApiResponse::error(__('api.errors.request_failed'), 422);
        }

        $emitOrderService->emitOfferAccepted($acceptedOffer);

        return ApiResponse::success(
            $acceptedOffer->status === OfferStatus::Accepted
                ? __('api.orders.accepted')
                : __('api.orders.accepted_pending_payment'),
            $offerAcceptanceService->summary($acceptedOffer),
        );
    }

    /**
     * The driver reports the job as done; the order waits for the customer to confirm it.
     */
    public function requestCompletion(
        Request $request,
        int $offer,
        EmitOrderService $emitOrderService,
        OrderCompletionService $orderCompletionService,
        OfferAcceptanceService $offerAcceptanceService,
    ): JsonResponse {
        $updatedOffer = $orderCompletionService->request($offer, $request->user('wensh')->getKey());

        if ($updatedOffer === null) {
            return ApiResponse::error(__('api.orders.completion_not_allowed'), 422);
        }

        $emitOrderService->emitCompletionRequestedToUser($updatedOffer);

        return ApiResponse::success(
            __('api.orders.completion_requested'),
            $offerAcceptanceService->summary($updatedOffer),
        );
    }
}
