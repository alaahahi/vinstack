<?php

namespace App\Services;

use App\Enums\SiteSubscriptionStatus;
use App\Models\VinstackSetting;
use App\Support\SiteSubscription;
use Illuminate\Support\Carbon;

class SiteSubscriptionService
{
    public function __construct(
        private readonly SiteSubscriptionMonitorBridge $monitor,
    ) {}

    public function current(): SiteSubscription
    {
        $settings = VinstackSetting::current();

        return $this->fromSettings($settings);
    }

    /**
     * @param  array{status: string, starts_on?: string|null, ends_on?: string|null}  $data
     */
    public function update(array $data): SiteSubscription
    {
        $settings = VinstackSetting::current();
        $status = SiteSubscriptionStatus::from($data['status']);

        $settings->update([
            'site_subscription_status' => $status->value,
            'site_subscription_status_updated_at' => now(),
            'site_subscription_starts_on' => $data['starts_on'] ?? null,
            'site_subscription_ends_on' => $data['ends_on'] ?? null,
        ]);

        $subscription = $this->fromSettings($settings->fresh());

        $this->monitor->notifyLocalChangeIfEnabled([
            'status' => $subscription->status->value,
            'starts_on' => $subscription->startsOn?->toDateString(),
            'ends_on' => $subscription->endsOn?->toDateString(),
            'status_updated_at' => $subscription->statusUpdatedAt?->toIso8601String(),
        ]);

        return $subscription;
    }

    private function fromSettings(VinstackSetting $settings): SiteSubscription
    {
        $status = SiteSubscriptionStatus::tryFrom((string) ($settings->site_subscription_status ?: ''))
            ?? SiteSubscriptionStatus::Unknown;

        return new SiteSubscription(
            status: $status,
            statusUpdatedAt: $settings->site_subscription_status_updated_at,
            startsOn: $this->asDate($settings->site_subscription_starts_on),
            endsOn: $this->asDate($settings->site_subscription_ends_on),
            recordedManually: true,
        );
    }

    private function asDate(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value)->startOfDay();
    }
}
