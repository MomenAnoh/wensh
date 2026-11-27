<?php

namespace App\Repositories\Admin;

use App\Models\Order;
use App\Models\User;
use App\Models\Wensh;

class AdminRepository
{
    /** @return array{users: int, drivers: int, pendingDrivers: int, approvedDrivers: int, orders: int} */
    public function dashboardStats(): array
    {
        return [
            'users' => User::query()->count(),
            'drivers' => Wensh::query()->count(),
            'pendingDrivers' => Wensh::query()->where('verification_status', 'pending')->count(),
            'approvedDrivers' => Wensh::query()->where('verification_status', 'approved')->count(),
            'orders' => Order::query()->count(),
        ];
    }
}
