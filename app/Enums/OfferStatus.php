<?php

namespace App\Enums;

enum OfferStatus: string
{
    case Pending = 'pending';
    case PendingForPayed = 'pending_for_payed';

    case Accepted = 'accepted';
    case Rejected = 'rejected';
}
