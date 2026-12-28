<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case PendingForPayed = 'pending_for_payed';
    case Accepted = 'accepted';
    case Cancelled = 'cancelled';
    case Completed = 'completed';
    case InWay = 'in_way';
    case PendingUserCompletion = 'pending_user_completion';
}
