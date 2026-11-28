<?php

namespace App\Http\Resources\Admin;

use App\Services\SiteSubscriptionMonitorBridge;
use App\Support\SiteSubscription;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SiteSubscription
 */
class SiteSubscriptionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var SiteSubscription $subscription */
        $subscription = $this->resource;

        return [
            'status' => $subscription->status->value,
            'status_updated_at' => $subscription->statusUpdatedAt?->toIso8601String(),
            'starts_on' => $subscription->startsOn?->toDateString(),
            'ends_on' => $subscription->endsOn?->toDateString(),
            'recorded_manually' => $subscription->recordedManually,
            'monitor' => [
                'future_host' => SiteSubscriptionMonitorBridge::FUTURE_HOST,
                'connected' => false,
                'sync_enabled' => false,
            ],
        ];
    }
}
