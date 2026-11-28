<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\PersonalAccessToken;
use App\Models\User;
use App\Services\Auth\SpaAccessTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SessionLifetimeTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_session_lasts_one_year_from_last_activity_and_survives_browser_close(): void
    {
        $this->assertSame(525600, (int) config('session.lifetime'));
        $this->assertFalse((bool) config('session.expire_on_close'));
        $this->assertSame('lax', config('session.same_site'));
        $this->assertTrue((bool) config('session.http_only'));

        $response = $this->get('/');
        $sessionCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === config('session.cookie'));
        $csrfCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === 'XSRF-TOKEN');

        $this->assertNotNull($sessionCookie);
        $this->assertGreaterThan(time(), $sessionCookie->getExpiresTime());
        $this->assertEqualsWithDelta(now()->addMinutes(525600)->getTimestamp(), $sessionCookie->getExpiresTime(), 5);
        $this->assertNotNull($csrfCookie);
    }

    public function test_spa_token_expires_one_year_from_login_not_last_activity(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-15 08:00:00'));

        $this->assertSame(525600, (int) config('sanctum.expiration'));

        $user = User::factory()->create(['role' => UserRole::Admin]);
        $token = app(SpaAccessTokenService::class)->issue($user);
        $model = PersonalAccessToken::findToken($token);

        $this->assertNotNull($model);
        $this->assertTrue(
            $model->expires_at->equalTo(Carbon::parse('2026-01-15 08:00:00')->addMinutes(525600))
        );

        Carbon::setTestNow(Carbon::parse('2026-06-15 08:00:00'));
        $this->assertNotNull(PersonalAccessToken::findToken($token));
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/me')->assertOk();

        Carbon::setTestNow(Carbon::parse('2027-01-15 08:01:00'));
        $this->forgetAuthGuards();
        $this->assertNull(PersonalAccessToken::findToken($token));
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_logout_revokes_the_current_spa_token(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Admin,
            'email' => 'year-session@example.com',
            'password' => bcrypt('secret123'),
        ]);

        $token = $this->postJson('/api/login', [
            'email' => 'year-session@example.com',
            'password' => 'secret123',
        ])->assertOk()->json('token');

        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/me')->assertOk();
        $this->assertNotNull(PersonalAccessToken::findToken($token));

        $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/logout')->assertOk();
        $this->forgetAuthGuards();
        $this->assertNull(PersonalAccessToken::findToken($token));
        $this->assertGuest('web');
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/me')->assertUnauthorized();

        $next = $this->postJson('/api/login', [
            'email' => 'year-session@example.com',
            'password' => 'secret123',
        ])->assertOk()->json('token');

        $this->forgetAuthGuards();
        $this->withHeader('Authorization', 'Bearer '.$next)->getJson('/api/me')->assertOk();
        $this->assertNotSame($token, $next);
    }

    private function forgetAuthGuards(): void
    {
        $this->app['auth']->forgetGuards();
    }
}
