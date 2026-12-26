<?php

namespace App\Services\Admin;

use App\Models\Admin;
use App\Models\Order;
use App\Models\Wensh;
use App\Notifications\AdminAlert;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Notification;

class AdminNotificationService
{
    public function orderCreated(Order $order): void
    {
        $this->send(new AdminAlert(AdminAlert::ORDER_CREATED, $order->id, [
            'id' => $order->id,
            'name' => $order->user === null ? null : ActivityLogger::nameOf($order->user),
        ]));
    }

    public function driverRegistered(Wensh $wensh): void
    {
        $this->send(new AdminAlert(AdminAlert::DRIVER_REGISTERED, $wensh->id, [
            'name' => ActivityLogger::nameOf($wensh),
        ]));
    }

    public function paymentReceived(Order $order): void
    {
        $this->send(new AdminAlert(AdminAlert::PAYMENT_RECEIVED, $order->id, [
            'id' => $order->id,
            'amount' => (string) $order->price,
        ]));
    }

    private function send(AdminAlert $alert): void
    {
        Notification::send(Admin::query()->where('is_active', true)->get(), $alert);
    }
}
