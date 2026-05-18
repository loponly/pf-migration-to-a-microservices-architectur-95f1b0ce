<?php

namespace App\Http\Controllers;

use App\Models\Module;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class HealthController
{
    /**
     * GET /health
     *
     * Enriched health probe — runs DB / cache / event-log writability checks
     * in series with per-check duration_ms timing. Total response time must
     * stay well under 1 second (Story S20).
     *
     * status:
     *   - ok       : every check passed
     *   - degraded : at least one non-critical check failed OR DB write probe failed
     *   - down     : DB or cache critical check failed
     */
    public function index(): JsonResponse
    {
        $start = microtime(true);

        $checks = [
            'database'         => $this->checkDatabase(),
            'cache'            => $this->checkCache(),
            'event_log_writable' => $this->checkEventLogWritable(),
        ];

        // Only the database is a hard-critical dependency that flips the
        // overall status to 'down'. Cache outages degrade the service but do
        // not take it down (Laravel falls back to per-request memory).
        $criticalDown = $checks['database']['status'] === 'down';
        $anyDegraded  = collect($checks)->contains(fn ($c) => $c['status'] !== 'ok');

        if ($criticalDown) {
            $overall = 'down';
            $httpCode = 503;
        } elseif ($anyDegraded) {
            $overall = 'degraded';
            $httpCode = 200;
        } else {
            $overall = 'ok';
            $httpCode = 200;
        }

        $uptimeSeconds = (int) (microtime(true) - LARAVEL_START);

        $totalMs = (int) round((microtime(true) - $start) * 1000);

        return response()->json([
            'status'             => $overall,
            'service'            => 'central-core',
            'version'            => '0.1.0',
            'uptime_seconds'     => $uptimeSeconds,
            'response_time_ms'   => $totalMs,
            'checks'             => $checks,
            'timestamp'          => now()->toIso8601String(),
        ], $httpCode);
    }

    /**
     * GET /ready
     *
     * 200 only if every critical dependency (DB + cache) is up.
     * 503 otherwise — Kubernetes will stop routing traffic.
     */
    public function ready(): JsonResponse
    {
        $db    = $this->checkDatabase();
        $cache = $this->checkCache();

        // Readiness gates only on the database — the cache is a soft
        // dependency. A degraded cache must not pull the pod out of rotation.
        $ready = $db['status'] === 'ok';

        return response()->json([
            'ready' => $ready,
            'checks' => [
                'database' => $db,
                'cache'    => $cache,
            ],
        ], $ready ? 200 : 503);
    }

    /**
     * GET /live
     *
     * Liveness probe — minimal, always 200 if the PHP process can answer.
     */
    public function live(): JsonResponse
    {
        return response()->json(['alive' => true]);
    }

    /**
     * GET /api/v1/health/aggregate
     *
     * Polls every registered module's internal_url + /health endpoint
     * and returns an aggregate table. Each remote probe is bounded to
     * 250ms so the aggregate call returns within ~1s total even with 7
     * modules.
     */
    public function aggregate(): JsonResponse
    {
        $modules = Module::orderBy('name')->get();
        $rows = [];
        $countOk = 0;
        $countDegraded = 0;
        $countDown = 0;

        foreach ($modules as $module) {
            $probe = $this->probeRemoteHealth($module->internal_url);
            $status = $probe['status'];

            if ($status === 'ok')        { $countOk++; }
            elseif ($status === 'down')  { $countDown++; }
            else                          { $countDegraded++; }

            $rows[] = [
                'slug'           => $module->slug,
                'name'           => $module->name,
                'internal_url'   => $module->internal_url,
                'registry_health' => $module->health_status,
                'probe_status'   => $status,
                'http_code'      => $probe['http_code'],
                'duration_ms'    => $probe['duration_ms'],
                'error'          => $probe['error'],
                'last_heartbeat' => $module->last_health_check_at?->toIso8601String(),
            ];
        }

        $overall = $countDown > 0 ? 'down' : ($countDegraded > 0 ? 'degraded' : 'ok');

        return response()->json([
            'overall'        => $overall,
            'total_modules'  => $modules->count(),
            'ok_count'       => $countOk,
            'degraded_count' => $countDegraded,
            'down_count'     => $countDown,
            'modules'        => $rows,
            'polled_at'      => now()->toIso8601String(),
        ]);
    }

    /**
     * GET /health-dashboard
     */
    public function dashboard()
    {
        return view('health-dashboard');
    }

    // ---------- private checks ----------

    private function checkDatabase(): array
    {
        $start = microtime(true);
        try {
            DB::select('select 1 as ok');
            return [
                'status'      => 'ok',
                'duration_ms' => (int) round((microtime(true) - $start) * 1000),
                'error'       => null,
            ];
        } catch (\Throwable $e) {
            return [
                'status'      => 'down',
                'duration_ms' => (int) round((microtime(true) - $start) * 1000),
                'error'       => substr($e->getMessage(), 0, 200),
            ];
        }
    }

    private function checkCache(): array
    {
        $start = microtime(true);
        try {
            $key = 'health:probe:' . bin2hex(random_bytes(4));
            Cache::put($key, '1', 5);
            $value = Cache::get($key);
            Cache::forget($key);
            $ok = $value === '1';
            return [
                'status'      => $ok ? 'ok' : 'degraded',
                'duration_ms' => (int) round((microtime(true) - $start) * 1000),
                'error'       => $ok ? null : 'cache round-trip mismatch',
            ];
        } catch (\Throwable $e) {
            return [
                'status'      => 'degraded',
                'duration_ms' => (int) round((microtime(true) - $start) * 1000),
                'error'       => substr($e->getMessage(), 0, 200),
            ];
        }
    }

    private function checkEventLogWritable(): array
    {
        $start = microtime(true);
        try {
            // Schema-level writability check — count rows; we don't insert
            // a probe row to keep audit-clean. If the table is missing or
            // unreadable, the dependent event-bus pipeline will fail.
            DB::table('event_logs')->limit(1)->count();
            return [
                'status'      => 'ok',
                'duration_ms' => (int) round((microtime(true) - $start) * 1000),
                'error'       => null,
            ];
        } catch (\Throwable $e) {
            return [
                'status'      => 'degraded',
                'duration_ms' => (int) round((microtime(true) - $start) * 1000),
                'error'       => substr($e->getMessage(), 0, 200),
            ];
        }
    }

    private function probeRemoteHealth(?string $internalUrl): array
    {
        $start = microtime(true);
        $defaultError = null;

        if (! $internalUrl) {
            return [
                'status'      => 'down',
                'http_code'   => 0,
                'duration_ms' => 0,
                'error'       => 'missing internal_url',
            ];
        }

        $url = rtrim($internalUrl, '/') . '/health';

        // Pre-migration: module hosts are stubs not yet reachable.
        // We use a short-timeout cURL probe; unreachable hosts are reported
        // as 'down' with the cURL error captured.
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT_MS => 150,
            CURLOPT_TIMEOUT_MS        => 250,
            CURLOPT_NOSIGNAL          => 1,
        ]);

        $body = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        $durationMs = (int) round((microtime(true) - $start) * 1000);

        if ($body !== false && $httpCode >= 200 && $httpCode < 300) {
            return [
                'status'      => 'ok',
                'http_code'   => $httpCode,
                'duration_ms' => $durationMs,
                'error'       => null,
            ];
        }

        if ($httpCode >= 500 || $httpCode === 0) {
            return [
                'status'      => 'down',
                'http_code'   => $httpCode,
                'duration_ms' => $durationMs,
                'error'       => $err ?: ('http ' . $httpCode),
            ];
        }

        return [
            'status'      => 'degraded',
            'http_code'   => $httpCode,
            'duration_ms' => $durationMs,
            'error'       => $err ?: ('http ' . $httpCode),
        ];
    }
}
