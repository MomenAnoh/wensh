<?php

namespace App\Services\Admin;

use App\Repositories\Admin\AdminRepository;
use App\Repositories\Admin\WenshRepository;

class AdminDashboardService
{
    public function __construct(
        private readonly AdminRepository $adminRepository,
        private readonly WenshRepository $wenshRepository,
    ) {}

    /** @return array{stats: array{users: int, drivers: int, pendingDrivers: int, approvedDrivers: int, orders: int}, pendingDrivers: mixed, sidebarPendingCount: int} */
    public function dashboardData(): array
    {
        return [
            'stats' => $this->adminRepository->dashboardStats(),
            'pendingDrivers' => $this->wenshRepository->latestPending(8),
            'sidebarPendingCount' => $this->wenshRepository->pendingCount(),
        ];
    }

    /** @return array{drivers: mixed, status: ?string, sidebarPendingCount: int} */
    public function driversData(?string $status): array
    {
        return [
            'drivers' => $this->wenshRepository->paginateByStatus($status),
            'status' => $status,
            'sidebarPendingCount' => $this->wenshRepository->pendingCount(),
        ];
    }
}
