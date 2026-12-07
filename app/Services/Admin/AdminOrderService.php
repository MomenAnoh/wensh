<?php

namespace App\Services\Admin;

use App\Enums\OfferStatus;
use App\Models\CarType;
use App\Models\Order;
use App\Repositories\Admin\OrderRepository;
use App\Repositories\Admin\WenshRepository;

class AdminOrderService
{
    public function __construct(
        private readonly OrderRepository $orderRepository,
        private readonly WenshRepository $wenshRepository,
    ) {}

    /**
     * Filter keys the orders list understands, in the order they appear in the query string.
     *
     * @var list<string>
     */
    public const FILTER_KEYS = [
        'status', 'type', 'search', 'car_type_id', 'payment_method', 'offers',
        'date_from', 'date_to', 'scheduled_from', 'scheduled_to', 'price_min', 'price_max', 'sort', 'per_page',
    ];

    /**
     * Filters that live in the collapsible "advanced" panel.
     *
     * @var list<string>
     */
    public const ADVANCED_FILTER_KEYS = [
        'car_type_id', 'payment_method', 'offers', 'date_from', 'date_to',
        'scheduled_from', 'scheduled_to', 'price_min', 'price_max',
    ];

    /**
     * @param  array<string, mixed>  $filters
     * @return array{orders: mixed, filters: array<string, ?string>, activeAdvancedFilters: int, statusCounts: array<string, int>, carTypes: mixed, sidebarPendingCount: int}
     */
    public function indexData(array $filters): array
    {
        $normalizedFilters = collect(self::FILTER_KEYS)
            ->mapWithKeys(fn (string $key): array => [$key => filled($filters[$key] ?? null) ? (string) $filters[$key] : null])
            ->all();

        return [
            'orders' => $this->orderRepository->paginate($filters, (int) ($normalizedFilters['per_page'] ?? 15)),
            'filters' => $normalizedFilters,
            'activeAdvancedFilters' => collect(self::ADVANCED_FILTER_KEYS)->filter(fn (string $key): bool => $normalizedFilters[$key] !== null)->count(),
            'statusCounts' => $this->orderRepository->countsByStatus(),
            'carTypes' => CarType::query()->orderBy('id')->get(['id', 'name_ar', 'name_en']),
            'sidebarPendingCount' => $this->wenshRepository->pendingCount(),
        ];
    }

    /**
     * @return array{order: Order, acceptedOffer: mixed, sidebarPendingCount: int}
     */
    public function showData(Order $order): array
    {
        $order = $this->orderRepository->loadDetails($order);

        return [
            'order' => $order,
            'acceptedOffer' => $order->offers->first(fn ($offer): bool => $offer->status === OfferStatus::Accepted),
            'sidebarPendingCount' => $this->wenshRepository->pendingCount(),
        ];
    }
}
