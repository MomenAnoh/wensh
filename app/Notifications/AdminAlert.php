<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * An in-dashboard alert. Only the facts are stored; the text is translated when it is displayed.
 */
class AdminAlert extends Notification
{
    public const ORDER_CREATED = 'order_created';

    public const DRIVER_REGISTERED = 'driver_registered';

    public const PAYMENT_RECEIVED = 'payment_received';

    /**
     * @param  array<string, string|int|null>  $details
     */
    public function __construct(
        private readonly string $kind,
        private readonly int $subjectId,
        private readonly array $details = [],
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{kind: string, subject_id: int, details: array<string, string|int|null>}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->kind,
            'subject_id' => $this->subjectId,
            'details' => $this->details,
        ];
    }

    /**
     * The dashboard page an alert of the given kind opens.
     */
    public static function targetUrl(string $kind, int $subjectId): string
    {
        return match ($kind) {
            self::ORDER_CREATED, self::PAYMENT_RECEIVED => route('admin.orders.show', $subjectId),
            self::DRIVER_REGISTERED => route('admin.drivers.index', ['status' => 'pending']),
            default => route('admin.notifications.index'),
        };
    }

    /**
     * @return array{icon: string, tone: string}
     */
    public static function appearance(string $kind): array
    {
        return match ($kind) {
            self::ORDER_CREATED => ['icon' => 'bi-bag-check', 'tone' => 'orange'],
            self::DRIVER_REGISTERED => ['icon' => 'bi-person-badge', 'tone' => 'navy'],
            self::PAYMENT_RECEIVED => ['icon' => 'bi-credit-card', 'tone' => 'green'],
            default => ['icon' => 'bi-bell', 'tone' => 'navy'],
        };
    }
}
