<?php

namespace App\Services;

use Illuminate\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;

/**
 * CacheBackend wraps Laravel's cache repository with a Redis-shaped API
 * (get / set / incr / expire). Phase Zero uses the file driver; Phase 1
 * swaps CACHE_STORE=redis with zero code changes.
 */
class CacheBackend
{
    private const HITS_KEY = 'cache:stats:hits';

    public function driver(): string
    {
        $store = Config::get('cache.default', 'file');
        if ($store === 'redis') {
            return 'redis';
        }
        // Phase Zero pins to file regardless of other defaults (e.g. database).
        return 'file';
    }

    private function store(): Repository
    {
        $store = Config::get('cache.default', 'file');
        if ($store === 'redis') {
            return Cache::store('redis');
        }
        return Cache::store('file');
    }

    public function get(string $key, $default = null)
    {
        $value = $this->store()->get($key, $default);
        if ($value !== $default && $value !== null) {
            $this->store()->increment(self::HITS_KEY);
        }
        return $value;
    }

    public function set(string $key, $value, int $ttlSeconds = 3600): bool
    {
        return $this->store()->put($key, $value, $ttlSeconds);
    }

    public function incr(string $key, int $by = 1, int $ttlSeconds = 60): int
    {
        $store = $this->store();
        if (! $store->has($key)) {
            $store->put($key, 0, $ttlSeconds);
        }
        return (int) $store->increment($key, $by);
    }

    public function expire(string $key, int $ttlSeconds): bool
    {
        $store = $this->store();
        $value = $store->get($key);
        if ($value === null) {
            return false;
        }
        return $store->put($key, $value, $ttlSeconds);
    }

    public function hits(): int
    {
        return (int) $this->store()->get(self::HITS_KEY, 0);
    }

    /**
     * Best-effort key count. The file driver does not expose enumeration,
     * so we count a small set of well-known prefixes used by the demo.
     */
    public function approximateKeyCount(): int
    {
        $count = 0;
        $probe = [
            'session-demo:greeting',
            'session-demo:counter',
            self::HITS_KEY,
        ];
        $store = $this->store();
        foreach ($probe as $k) {
            if ($store->has($k)) {
                $count++;
            }
        }
        return $count;
    }
}
