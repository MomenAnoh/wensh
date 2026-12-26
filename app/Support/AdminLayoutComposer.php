<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Setting;
use App\Repositories\Admin\WenshRepository;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Supplies the counters, notifications and logo that every dashboard page shows around its content.
 */
class AdminLayoutComposer
{
    public const LATEST_NOTIFICATIONS = 8;

    public function __construct(private readonly WenshRepository $wenshRepository) {}

    public function compose(View $view): void
    {
        /** @var Admin $admin */
        $admin = auth('admin')->user();
        $logo = Setting::query()->value('logo');

        $view->with([
            'adminCounters' => $this->counters($admin),
            'latestNotifications' => $admin->notifications()->limit(self::LATEST_NOTIFICATIONS)->get(),
            'brandLogoUrl' => $logo
                ? Storage::disk('public')->url($logo)
                : asset('metis/assets/images/wensh-pin.svg'),
        ]);
    }

    /**
     * @return array{verified_drivers: int, pending_drivers: int, pending_orders: int, unread_notifications: int}
     */
    public function counters(Admin $admin): array
    {
        return [
            'verified_drivers' => $this->wenshRepository->approvedCount(),
            'pending_drivers' => $this->wenshRepository->pendingCount(),
            'pending_orders' => Order::query()->where('status', OrderStatus::Pending)->count(),
            'unread_notifications' => $admin->unreadNotifications()->count(),
        ];
    }
}
