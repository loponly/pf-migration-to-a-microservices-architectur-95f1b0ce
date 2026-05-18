<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * TraceController — Story S14
 *
 * Two endpoints that demonstrate gateway-level request validation + tracing:
 *  - GET /api/v1/trace/echo    — echoes the round-tripped Correlation-Id header
 *                                and (optionally) decoded JWT claims when an
 *                                Authorization header is present.
 *  - GET /api/v1/trace/recent  — last 20 audit_log entries grouped by
 *                                correlation_id, so a reviewer can read the
 *                                multi-call trace produced by /trace UI.
 *
 * No JWT is required on /trace/echo so the response can demonstrate both the
 * "anonymous" path (correlation_id only) and the "authenticated" path (claims
 * decoded). In production, the Kong jwt plugin still gates the route — the
 * controller simply tolerates an absent header so it works in the demo too.
 */
class TraceController extends \Illuminate\Routing\Controller
{
    public function echo(Request $request): JsonResponse
    {
        $cid       = app('correlation_id');
        $authValue = $request->header('Authorization', '');
        $claims    = null;
        $jwtError  = null;

        if ($authValue && stripos($authValue, 'Bearer ') === 0) {
            $token  = substr($authValue, 7);
            $secret = env('KEYCLOAK_STUB_SECRET', 'demo-secret-do-not-use-in-prod');
            try {
                $decoded = JWT::decode($token, new Key($secret, 'HS256'));
                $claims  = [
                    'sub'   => $decoded->sub   ?? null,
                    'realm' => $decoded->realm ?? null,
                    'roles' => $decoded->roles ?? [],
                    'scope' => $decoded->scope ?? null,
                    'iss'   => $decoded->iss   ?? null,
                    'exp'   => $decoded->exp   ?? null,
                ];
            } catch (\Throwable $e) {
                $jwtError = $e->getMessage();
            }
        }

        AuditLog::create([
            'correlation_id' => $cid,
            'actor'          => $claims['sub'] ?? 'anonymous',
            'event_type'     => 'trace.echo',
            'event_category' => 'system',
            'resource_type'  => 'gateway',
            'resource_id'    => 'trace-echo',
            'payload'        => [
                'authenticated' => $claims !== null,
                'jwt_error'     => $jwtError,
            ],
        ]);

        return response()->json([
            'correlation_id'    => $cid,
            'received_header'   => $request->header('X-Correlation-Id'),
            'header_round_trip' => $request->header('X-Correlation-Id') === $cid,
            'authenticated'     => $claims !== null,
            'claims'            => $claims,
            'jwt_error'         => $jwtError,
            'note'              => 'In production Kong validates the JWT at the gateway and injects X-Correlation-Id. See kong/kong.declarative.yml.',
        ]);
    }

    public function recent(): JsonResponse
    {
        $rows = AuditLog::orderByDesc('id')->limit(20)->get();

        $groups = [];
        foreach ($rows as $row) {
            $cid = $row->correlation_id ?: 'unknown';
            if (! isset($groups[$cid])) {
                $groups[$cid] = [
                    'correlation_id' => $cid,
                    'first_seen'     => $row->created_at?->toIso8601String(),
                    'last_seen'      => $row->created_at?->toIso8601String(),
                    'event_count'    => 0,
                    'events'         => [],
                ];
            }
            $groups[$cid]['event_count']++;
            $groups[$cid]['first_seen'] = $row->created_at?->toIso8601String();
            $groups[$cid]['events'][]   = [
                'id'             => $row->id,
                'actor'          => $row->actor,
                'event_type'     => $row->event_type,
                'event_category' => $row->event_category,
                'resource_type'  => $row->resource_type,
                'resource_id'    => $row->resource_id,
                'created_at'     => $row->created_at?->toIso8601String(),
            ];
        }

        $traces = array_values($groups);
        usort($traces, fn ($a, $b) => strcmp($b['last_seen'] ?? '', $a['last_seen'] ?? ''));

        return response()->json([
            'traces'           => $traces,
            'total_traces'     => count($traces),
            'total_events'     => array_sum(array_column($traces, 'event_count')),
            'window'           => 'last 20 audit_log entries',
            'grouped_by'       => 'correlation_id',
        ]);
    }
}
