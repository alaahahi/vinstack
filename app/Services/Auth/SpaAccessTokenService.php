<?php

namespace App\Services\Auth;

use App\Models\PersonalAccessToken;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Throwable;

/**
 * Issues signed SPA bearer tokens without writing personal_access_tokens.
 * Avoids SQLite "database is locked" on login under concurrent traffic.
 */
class SpaAccessTokenService
{
    public const TOKEN_NAME = 'spa';

    public const TOKEN_PREFIX = 'st1.';

    public const REVOKE_CACHE_PREFIX = 'spa_revoked:';

    /**
     * Token lifetime is counted from issuance (login / 2FA confirm), not last activity.
     */
    public function issue(User $user): string
    {
        $expirationMinutes = (int) config('sanctum.expiration', 525600);
        $expiresAt = $expirationMinutes > 0
            ? now()->addMinutes($expirationMinutes)
            : now()->addYear();

        return $this->encode([
            'uid' => (int) $user->id,
            'typ' => 'access',
            'name' => self::TOKEN_NAME,
            'abilities' => ['*'],
            'iat' => now()->getTimestamp(),
            'exp' => $expiresAt->getTimestamp(),
            'jti' => (string) Str::uuid(),
        ]);
    }

    public function isStatelessToken(?string $plain): bool
    {
        return is_string($plain) && str_starts_with($plain, self::TOKEN_PREFIX);
    }

    public function resolveAccessTokenModel(string $plain): ?PersonalAccessToken
    {
        $payload = $this->decode($plain);

        if (! $payload
            || ($payload['typ'] ?? null) !== 'access'
            || ($payload['name'] ?? null) !== self::TOKEN_NAME
            || (int) ($payload['exp'] ?? 0) < now()->getTimestamp()
            || $this->isRevoked((string) ($payload['jti'] ?? ''))
        ) {
            return null;
        }

        /** @var User|null $user */
        $user = User::query()->find((int) ($payload['uid'] ?? 0));

        if (! $user) {
            return null;
        }

        $token = new PersonalAccessToken([
            'name' => self::TOKEN_NAME,
            'token' => hash('sha256', $plain),
            'abilities' => $payload['abilities'] ?? ['*'],
            'expires_at' => now()->setTimestamp((int) $payload['exp']),
        ]);

        $issuedAt = (int) ($payload['iat'] ?? $payload['exp']);

        $token->forceFill([
            'id' => 0,
            'tokenable_type' => $user->getMorphClass(),
            'tokenable_id' => $user->getKey(),
            'created_at' => now()->setTimestamp($issuedAt > 0 ? $issuedAt : now()->getTimestamp()),
            'updated_at' => now(),
        ]);
        $token->jti = (string) ($payload['jti'] ?? '');
        $token->exists = true;
        $token->markAsStateless();
        $token->setRelation('tokenable', $user);

        return $token;
    }

    public function revoke(?string $plain): void
    {
        if (! is_string($plain) || $plain === '') {
            return;
        }

        $payload = $this->decode($plain);

        $this->revokeJti(
            (string) ($payload['jti'] ?? ''),
            (int) ($payload['exp'] ?? 0),
        );
    }

    public function revokeCurrent(?PersonalAccessToken $token): void
    {
        if (! $token) {
            return;
        }

        $jti = (string) ($token->jti ?? '');
        $exp = $token->expires_at?->getTimestamp() ?? 0;

        $this->revokeJti($jti, $exp);
    }

    public function revokeJti(string $jti, int $exp): void
    {
        if ($jti === '' || $exp <= now()->getTimestamp()) {
            return;
        }

        Cache::put(
            self::REVOKE_CACHE_PREFIX.$jti,
            1,
            now()->setTimestamp($exp),
        );
    }

    public function isRevoked(string $jti): bool
    {
        return $jti !== '' && Cache::has(self::REVOKE_CACHE_PREFIX.$jti);
    }

    /**
     * @param  array{uid:int,typ:string,name:string,abilities:array<int,string>,iat:int,exp:int,jti:string}  $payload
     */
    private function encode(array $payload): string
    {
        return self::TOKEN_PREFIX.Crypt::encryptString(json_encode($payload, JSON_THROW_ON_ERROR));
    }

    /**
     * @return array{uid?:int,typ?:string,name?:string,abilities?:array<int,string>,exp?:int,jti?:string}|null
     */
    private function decode(string $plain): ?array
    {
        if (! $this->isStatelessToken($plain)) {
            return null;
        }

        try {
            $json = Crypt::decryptString(substr($plain, strlen(self::TOKEN_PREFIX)));
            $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return null;
        }

        return is_array($payload) ? $payload : null;
    }
}
