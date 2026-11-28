<?php

namespace Tests\Feature;

use App\Enums\SiteSubscriptionStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Models\VinstackSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminSiteSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_read_or_update_site_subscription(): void
    {
        $this->getJson('/api/admin/site-subscription')->assertUnauthorized();
        $this->putJson('/api/admin/site-subscription', [
            'status' => SiteSubscriptionStatus::Paid->value,
        ])->assertUnauthorized();
    }

    public function test_dealer_cannot_read_or_update_site_subscription(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::Dealer]));

        $this->getJson('/api/admin/site-subscription')->assertForbidden();
        $this->putJson('/api/admin/site-subscription', [
            'status' => SiteSubscriptionStatus::Paid->value,
        ])->assertForbidden();
    }

    public function test_admin_sees_unknown_defaults_and_manual_monitor_stub(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::Admin]));

        $this->getJson('/api/admin/site-subscription')
            ->assertOk()
            ->assertJsonPath('data.status', 'unknown')
            ->assertJsonPath('data.status_updated_at', null)
            ->assertJsonPath('data.starts_on', null)
            ->assertJsonPath('data.ends_on', null)
            ->assertJsonPath('data.recorded_manually', true)
            ->assertJsonPath('data.monitor.future_host', 'monitor.intellij-app.com')
            ->assertJsonPath('data.monitor.connected', false)
            ->assertJsonPath('data.monitor.sync_enabled', false);
    }

    public function test_admin_can_save_paid_status_and_valid_dates(): void
    {
        Http::preventStrayRequests();
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::Admin]));

        $this->putJson('/api/admin/site-subscription', [
            'status' => SiteSubscriptionStatus::Paid->value,
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.starts_on', '2026-01-01')
            ->assertJsonPath('data.ends_on', '2026-12-31')
            ->assertJsonPath('data.recorded_manually', true)
            ->assertJsonPath('data.monitor.connected', false);

        $this->assertNotNull(VinstackSetting::current()->site_subscription_status_updated_at);
        $this->assertSame('paid', VinstackSetting::current()->site_subscription_status);
        $this->assertCount(0, Http::recorded());
    }

    public function test_admin_can_clear_optional_dates(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::Admin]));
        VinstackSetting::current()->update([
            'site_subscription_status' => SiteSubscriptionStatus::Unpaid->value,
            'site_subscription_starts_on' => '2026-02-01',
            'site_subscription_ends_on' => '2026-03-01',
        ]);

        $this->putJson('/api/admin/site-subscription', [
            'status' => SiteSubscriptionStatus::Unknown->value,
            'starts_on' => null,
            'ends_on' => null,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'unknown')
            ->assertJsonPath('data.starts_on', null)
            ->assertJsonPath('data.ends_on', null);
    }

    public function test_invalid_status_and_dates_are_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::Admin]));

        $this->putJson('/api/admin/site-subscription', [
            'status' => 'pending',
        ])->assertUnprocessable();

        $this->putJson('/api/admin/site-subscription', [
            'status' => 'paid',
            'starts_on' => 'not-a-date',
        ])->assertUnprocessable();

        $this->putJson('/api/admin/site-subscription', [
            'status' => 'paid',
            'starts_on' => '2026-12-31',
            'ends_on' => '2026-01-01',
        ])->assertUnprocessable();
    }
}
