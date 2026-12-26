<?php

namespace App\Repositories\Admin;

use App\Models\ActivityLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ActivityLogRepository
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));

        return ActivityLog::query()
            ->when($filters['category'] ?? null, fn (Builder $query, string $category) => $query->where('category', $category))
            ->when($filters['event'] ?? null, fn (Builder $query, string $event) => $query->where('event', $event))
            ->when($filters['causer'] ?? null, fn (Builder $query, string $causer) => $causer === 'system'
                ? $query->whereNull('causer_type')
                : $query->where('causer_type', ActivityLog::CAUSERS[$causer]))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn (Builder $query) => $query
                    ->where('causer_name', 'like', $like)
                    ->orWhere('subject_label', 'like', $like)
                    ->orWhere('ip_address', 'like', $like));
            })
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return Collection<int, ActivityLog>
     */
    public function latest(int $limit): Collection
    {
        return ActivityLog::query()->latest('id')->limit($limit)->get();
    }

    /**
     * @return array<string, int>
     */
    public function countsByCategory(): array
    {
        return ActivityLog::query()
            ->toBase()
            ->selectRaw('category, count(*) as aggregate')
            ->groupBy('category')
            ->pluck('aggregate', 'category')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();
    }

    /**
     * @return list<string>
     */
    public function events(): array
    {
        return ActivityLog::query()->distinct()->orderBy('event')->pluck('event')->all();
    }
}
