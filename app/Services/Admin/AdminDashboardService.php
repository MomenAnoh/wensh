<?php

namespace App\Services\Admin;

use App\Repositories\Admin\ActivityLogRepository;
use App\Repositories\Admin\AdminRepository;
use App\Repositories\Admin\WenshRepository;

class AdminDashboardService
{
    public function __construct(
        private readonly AdminRepository $adminRepository,
        private readonly WenshRepository $wenshRepository,
        private readonly ActivityLogRepository $activityLogRepository,
    ) {}

    /** @return array{stats: array{users: int, drivers: int, pendingDrivers: int, approvedDrivers: int, orders: int}, pendingDrivers: mixed, recentActivity: mixed} */
    public function dashboardData(): array
    {
        return [
            'stats' => $this->adminRepository->dashboardStats(),
            'pendingDrivers' => $this->wenshRepository->latestPending(8),
            'recentActivity' => $this->activityLogRepository->latest(8),
        ];
    }

    /** @return array{drivers: mixed, status: ?string} */
    public function driversData(?string $status): array
    {
        return [
            'drivers' => $this->wenshRepository->paginateByStatus($status),
            'status' => $status,
        ];
    }
}
