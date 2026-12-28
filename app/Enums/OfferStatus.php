<?php

namespace App\Enums;

enum OfferStatus: string
{
    case Pending = 'pending';
    case PendingForPayed = 'pending_for_payed';

    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case PendingUserCompletion = 'pending_user_completion';
    case Completed = 'completed';

    /**
     * Statuses of the offer that won its order, from acceptance to completion.
     *
     * @return list<self>
     */
    public static function winning(): array
    {
        return [self::Accepted, self::PendingUserCompletion, self::Completed];
    }
}
