<?php

namespace App\Http\Middleware;

use App\Services\CacheBackend;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RateLimit middleware — Story S17.
 *
 * Backed by CacheBackend (file driver in Phase Zero, redis in Phase 1).
 * Allows up to MAX_REQUESTS per WINDOW_SECONDS per client IP.
 * Returns 429 with Retry-After when exceeded.
 */
class RateLimit
{
    public const MAX_REQUESTS    = 60;
    public const WINDOW_SECONDS  = 60;

    public function handle(Request $request, Closure $next): Response
    {
        $cache = new CacheBackend();
        $ip    = $request->ip() ?: 'unknown';
        $key   = 'ratelimit:auth-token:' . $ip;

        $count = $cache->incr($key, 1, self::WINDOW_SECONDS);

        if ($count > self::MAX_REQUESTS) {
            return response()->json([
                'error'        => 'rate_limit_exceeded',
                'message'      => 'Too many token requests. Backed by ' . $cache->driver() . ' cache.',
                'limit'        => self::MAX_REQUESTS,
                'window_secs'  => self::WINDOW_SECONDS,
                'retry_after'  => self::WINDOW_SECONDS,
                'driver'       => $cache->driver(),
            ], 429, [
                'Retry-After'           => (string) self::WINDOW_SECONDS,
                'X-RateLimit-Limit'     => (string) self::MAX_REQUESTS,
                'X-RateLimit-Remaining' => '0',
            ]);
        }

        /** @var Response $response */
        $response = $next($request);
        $response->headers->set('X-RateLimit-Limit', (string) self::MAX_REQUESTS);
        $response->headers->set('X-RateLimit-Remaining', (string) max(0, self::MAX_REQUESTS - $count));
        $response->headers->set('X-RateLimit-Driver', $cache->driver());
        return $response;
    }
}
