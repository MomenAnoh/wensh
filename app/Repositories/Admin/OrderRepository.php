<?php

namespace App\Repositories\Admin;

use App\Enums\OfferStatus;
use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class OrderRepository
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = Order::query()
            ->with(['user:id,name,phone_code,phone', 'carType:id,name_ar,name_en'])
            ->withCount('offers');

        $this->applyFilters($query, $filters);
        $this->applySort($query, $filters['sort'] ?? null);

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @return array<string, int>
     */
    public function countsByStatus(): array
    {
        return Order::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();
    }

    public function loadDetails(Order $order): Order
    {
        return $order->load([
            'user',
            'carType',
            'offers' => fn ($query) => $query->with(['user:id,name,phone_code,phone', 'wensh'])->oldest(),
        ]);
    }

    /**
     * @param  Builder<Order>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        $search = trim((string) ($filters['search'] ?? ''));

        $query
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type))
            ->when($filters['car_type_id'] ?? null, fn (Builder $query, mixed $carTypeId) => $query->where('car_type_id', $carTypeId))
            ->when($filters['payment_method'] ?? null, fn (Builder $query, string $method) => $query->where('payment_methods', $method))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->when($filters['scheduled_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('scheduled_day', '>=', $date))
            ->when($filters['scheduled_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('scheduled_day', '<=', $date))
            ->when(isset($filters['price_min']), fn (Builder $query) => $query->where('driver_price', '>=', $filters['price_min']))
            ->when(isset($filters['price_max']), fn (Builder $query) => $query->where('driver_price', '<=', $filters['price_max']))
            ->when(($filters['offers'] ?? null) === 'with', fn (Builder $query) => $query->has('offers'))
            ->when(($filters['offers'] ?? null) === 'without', fn (Builder $query) => $query->doesntHave('offers'))
            ->when(($filters['offers'] ?? null) === 'accepted', fn (Builder $query) => $query->whereHas('offers', fn (Builder $query) => $query->whereIn('status', OfferStatus::winning())))
            ->when($search !== '', fn (Builder $query) => $this->applySearch($query, $search));
    }

    /**
     * Matches the order number, the customer, either address, or the driver of any offer.
     *
     * @param  Builder<Order>  $query
     */
    private function applySearch(Builder $query, string $search): void
    {
        $orderNumber = ltrim($search, '#');
        $like = '%'.addcslashes($search, '%_\\').'%';

        $query->where(function (Builder $query) use ($orderNumber, $like): void {
            $query->when(ctype_digit($orderNumber), fn (Builder $query) => $query->whereKey((int) $orderNumber))
                ->orWhere('from_address', 'like', $like)
                ->orWhere('to_address', 'like', $like)
                ->orWhereHas('user', fn (Builder $query) => $query
                    ->where('name', 'like', $like)
                    ->orWhere('phone', 'like', $like))
                ->orWhereHas('offers.wensh', fn (Builder $query) => $query
                    ->where('full_name', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('truck_plate_number', 'like', $like));
        });
    }

    /**
     * @param  Builder<Order>  $query
     */
    private function applySort(Builder $query, ?string $sort): void
    {
        match ($sort) {
            'oldest' => $query->oldest()->orderBy('id'),
            'price_desc' => $query->orderByDesc('driver_price')->latest(),
            'price_asc' => $query->orderBy('driver_price')->latest(),
            'offers_desc' => $query->orderByDesc('offers_count')->latest(),
            default => $query->latest()->orderByDesc('id'),
        };
    }
}
