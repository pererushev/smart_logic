<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class IdempotencyService
{
    private const KEY_PREFIX = 'idempotency:';

    public function remember(string $idempotencyKey, callable $callback): mixed
    {
        $cacheKey = self::KEY_PREFIX.$idempotencyKey;

        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }

        $result = $callback();

        Cache::put(
            $cacheKey,
            $result,
            (int) config('notification.idempotency_ttl', 86400),
        );

        return $result;
    }

    public function forget(string $idempotencyKey): void
    {
        Cache::forget(self::KEY_PREFIX.$idempotencyKey);
    }
}
