<?php

namespace App\Enums;

enum SiteSubscriptionStatus: string
{
    case Unknown = 'unknown';
    case Paid = 'paid';
    case Unpaid = 'unpaid';
}
