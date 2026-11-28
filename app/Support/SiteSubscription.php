<?php

namespace App\Support;

use App\Enums\SiteSubscriptionStatus;
use Illuminate\Support\Carbon;

/**
 * Site-level subscription record (not dealer accounts).
 */
final class SiteSubscription
{
    public function __construct(
        public readonly SiteSubscriptionStatus $status,
        public readonly ?Carbon $statusUpdatedAt,
        public readonly ?Carbon $startsOn,
        public readonly ?Carbon $endsOn,
        public readonly bool $recordedManually = true,
    ) {}
}
