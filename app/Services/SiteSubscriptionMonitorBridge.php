<?php

namespace App\Services;

/**
 * Reserved seam for a future site-subscription link to monitor.intellij-app.com.
 *
 * This class must not open sockets, HTTP clients, or assume a remote contract.
 */
final class SiteSubscriptionMonitorBridge
{
    public const FUTURE_HOST = 'monitor.intellij-app.com';

    public function isConnected(): bool
    {
        return false;
    }

    public function isSyncEnabled(): bool
    {
        return false;
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    public function notifyLocalChangeIfEnabled(array $snapshot): void
    {
        if (! $this->isSyncEnabled()) {
            return;
        }

        // Intentionally empty until a remote contract exists.
        unset($snapshot);
    }
}
