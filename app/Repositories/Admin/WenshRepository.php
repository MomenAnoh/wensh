<?php

namespace App\Repositories\Admin;

use App\Models\Wensh;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class WenshRepository
{
    public function pendingCount(): int
    {
        return Wensh::query()->where('verification_status', 'pending')->count();
    }

    public function approvedCount(): int
    {
        return Wensh::query()->where('verification_status', 'approved')->count();
    }

    /** @return Collection<int, Wensh> */
    public function latestPending(int $limit): Collection
    {
        return Wensh::query()->where('verification_status', 'pending')->latest()->limit($limit)->get();
    }

    public function paginateByStatus(?string $status, int $perPage = 15): LengthAwarePaginator
    {
        return Wensh::query()
            ->when($status !== null, fn ($query) => $query->where('verification_status', $status))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function approve(Wensh $wensh): void
    {
        $wensh->forceFill([
            'verification_status' => 'approved',
            'is_veryfaied' => true,
            'is_active' => true,
            'rejection_reason' => null,
        ])->save();
    }

    public function reject(Wensh $wensh, string $reason): void
    {
        $wensh->forceFill([
            'verification_status' => 'rejected',
            'is_veryfaied' => false,
            'is_active' => false,
            'rejection_reason' => $reason,
        ])->save();
    }

    public function documentPath(Wensh $wensh, string $document): ?string
    {
        return match ($document) {
            'license' => $wensh->lisence_image,
            'truck' => $wensh->truck_image,
            default => null,
        };
    }
}
