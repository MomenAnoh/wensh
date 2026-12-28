<?php

namespace App\Http\Controllers\Api\User;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\User\Order\CalcSuggestedPriceRequest;
use App\Http\Requests\Api\User\Order\StoreOrderRequest;
use App\Http\Resources\Api\User\OrderCardCollection;
use App\Http\Resources\Api\User\OrderResource;
use App\Models\Order;
use App\Models\OrderOffer;
use App\Services\User\OrderService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'filter' => ['sometimes', 'string', Rule::in(['current', 'scheduled', 'previous'])],
        ]);
        $filter = $validated['filter'] ?? 'current';
        $perPage = min(max($request->integer('per_page', 15), 1), 50);
        $ordersQuery = Order::query()
            ->where('user_id', $request->user('api')->getKey());

        if ($filter === 'current') {
            $today = now()->toDateString();
            $time = now()->format('H:i:s');

            $ordersQuery->where(function (Builder $query) use ($today, $time): void {
                $query->where(function (Builder $query): void {
                    $query->where('type', 'normal')
                        ->whereIn('status', [
                            OrderStatus::Accepted->value,
                            OrderStatus::PendingUserCompletion->value,
                        ]);
                })->orWhere(function (Builder $query) use ($today, $time): void {
                    $query->where('type', 'scheduled')
                        ->whereNotIn('status', [OrderStatus::Completed->value, OrderStatus::Cancelled->value])
                        ->where(function (Builder $query) use ($today, $time): void {
                            $query->where('scheduled_day', '<', $today)
                                ->orWhere(function (Builder $query) use ($today, $time): void {
                                    $query->where('scheduled_day', $today)
                                        ->where('scheduled_time', '<=', $time);
                                });
                        });
                });
            });
        } elseif ($filter === 'scheduled') {
            $ordersQuery->where('type', 'scheduled')
                ->whereNotIn('status', [OrderStatus::Completed->value, OrderStatus::Cancelled->value]);
        } else {
            $ordersQuery->whereIn('status', [OrderStatus::Completed->value, OrderStatus::Cancelled->value]);
        }

        $orders = $ordersQuery
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage)
            ->appends(['filter' => $filter, 'per_page' => $perPage]);

        return ApiResponse::success(
            __('api.orders.loaded'),
            OrderCardCollection::make($orders)->response()->getData(true),
        );
    }

    public function show(Request $request, int $order): JsonResponse
    {
        $order = Order::query()
            ->where('user_id', $request->user('api')->getKey())
            ->findOrFail($order);

        return ApiResponse::success(
            __('api.orders.loaded'),
            OrderResource::make($order->load([
                'offers' => fn ($query) => $query->with(['order', ...OrderOffer::partyRelations()]),
            ]))->resolve($request),
        );
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->create($request->user('api'), $request->validated());

        if ($order->payment_methods === 'online') {
            return $this->orderService->paymentUrls($order);
        }

        return ApiResponse::success(
            __('api.orders.created'),
            OrderResource::make($order)->resolve($request),
            201,
        );
    }

    public function calcSuggestedPrice(CalcSuggestedPriceRequest $request): JsonResponse
    {
        $data = $this->orderService->calcSuggestedPrice($request->validated());

        return ApiResponse::success(
            __('api.orders.price_calculated'),
            $data,
        );
    }
}
