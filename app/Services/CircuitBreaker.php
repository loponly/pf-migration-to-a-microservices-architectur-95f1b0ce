<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * In-Core circuit breaker — closed | open | half-open.
 *
 * State per module is stored in the cache backend (file driver in Phase 0,
 * Redis in Phase 1 with zero code changes — Story S17 substrate).
 *
 * Algorithm:
 *   - closed:    requests flow through; failures increment counter.
 *   - open:      requests short-circuit immediately (no upstream call).
 *                After OPEN_FOR_SECONDS a single probe transitions to half-open.
 *   - half-open: one trial request; success → closed, failure → open (reset timer).
 */
class CircuitBreaker
{
    public const STATE_CLOSED    = 'closed';
    public const STATE_OPEN      = 'open';
    public const STATE_HALF_OPEN = 'half-open';

    public const FAIL_THRESHOLD     = 5;
    public const OPEN_FOR_SECONDS   = 30;
    public const PROBE_INTERVAL_SEC = 5;

    private const TTL_SECONDS = 3600;

    public function state(string $slug): array
    {
        $raw = Cache::store('file')->get($this->key($slug));
        if (! is_array($raw)) {
            $raw = $this->defaultState();
            Cache::store('file')->put($this->key($slug), $raw, self::TTL_SECONDS);
        }

        // Auto-transition open → half-open after the cool-down window.
        if ($raw['state'] === self::STATE_OPEN
            && $raw['opened_at'] !== null
            && (time() - (int) $raw['opened_at']) >= self::OPEN_FOR_SECONDS) {
            $raw['state']            = self::STATE_HALF_OPEN;
            $raw['last_transition'] = time();
            Cache::store('file')->put($this->key($slug), $raw, self::TTL_SECONDS);
        }

        return array_merge($raw, [
            'slug'              => $slug,
            'fail_threshold'    => self::FAIL_THRESHOLD,
            'open_for_seconds'  => self::OPEN_FOR_SECONDS,
            'probe_interval'    => self::PROBE_INTERVAL_SEC,
        ]);
    }

    public function recordSuccess(string $slug): array
    {
        $s = $this->state($slug);
        $s['state']            = self::STATE_CLOSED;
        $s['failure_count']    = 0;
        $s['opened_at']        = null;
        $s['last_transition']  = time();
        Cache::store('file')->put($this->key($slug), $this->strip($s), self::TTL_SECONDS);
        return $this->state($slug);
    }

    public function recordFailure(string $slug): array
    {
        $s = $this->state($slug);
        $s['failure_count'] = (int) $s['failure_count'] + 1;
        if ($s['failure_count'] >= self::FAIL_THRESHOLD || $s['state'] === self::STATE_HALF_OPEN) {
            $s['state']           = self::STATE_OPEN;
            $s['opened_at']       = time();
            $s['last_transition'] = time();
        }
        Cache::store('file')->put($this->key($slug), $this->strip($s), self::TTL_SECONDS);
        return $this->state($slug);
    }

    public function trip(string $slug): array
    {
        $s = [
            'state'           => self::STATE_OPEN,
            'failure_count'   => self::FAIL_THRESHOLD,
            'opened_at'       => time(),
            'last_transition' => time(),
        ];
        Cache::store('file')->put($this->key($slug), $s, self::TTL_SECONDS);
        return $this->state($slug);
    }

    public function reset(string $slug): array
    {
        Cache::store('file')->put($this->key($slug), $this->defaultState(), self::TTL_SECONDS);
        return $this->state($slug);
    }

    public function allows(string $slug): bool
    {
        $s = $this->state($slug);
        return $s['state'] !== self::STATE_OPEN;
    }

    private function key(string $slug): string
    {
        return 'circuit-breaker:' . $slug;
    }

    private function defaultState(): array
    {
        return [
            'state'           => self::STATE_CLOSED,
            'failure_count'   => 0,
            'opened_at'       => null,
            'last_transition' => time(),
        ];
    }

    private function strip(array $s): array
    {
        return [
            'state'           => $s['state'],
            'failure_count'   => $s['failure_count'],
            'opened_at'       => $s['opened_at'],
            'last_transition' => $s['last_transition'],
        ];
    }
}
