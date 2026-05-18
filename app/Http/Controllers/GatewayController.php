<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GatewayController — Kong Gateway simulation endpoints (F9).
 *
 * Kong cannot run inside this single-container prototype. These endpoints
 * represent the routing table and upstream-resolution logic that a production
 * Kong declarative config would implement. The kong/kong.declarative.yml file
 * at the workdir root is the real deliverable artifact for Phase 1 operations.
 */
class GatewayController extends \Illuminate\Routing\Controller
{
    /** GET /api/v1/gateway/clients */
    public function clients(): JsonResponse
    {
        return response()->json([
            'kong_version' => '3.x declarative (dbless)',
            'note'         => 'Kong is the sole external entry point in production. This endpoint describes the routing table encoded in kong/kong.declarative.yml.',
            'clients'      => $this->clientRegistry(),
        ]);
    }

    /** GET /api/v1/gateway/upstream-resolve?path=<path> */
    public function upstreamResolve(Request $request): JsonResponse
    {
        $path = $request->query('path', '');

        if ($path === '') {
            return response()->json(['error' => 'query parameter "path" is required'], 400);
        }

        $match = $this->resolveUpstream($path);

        if ($match === null) {
            return response()->json([
                'path'     => $path,
                'resolved' => false,
                'reason'   => 'No Kong route matched this path. Check kong/kong.declarative.yml.',
            ], 404);
        }

        return response()->json([
            'path'            => $path,
            'resolved'        => true,
            'upstream_host'   => $match['upstream_host'],
            'upstream_module' => $match['upstream_module'],
            'client_type'     => $match['client_type'],
            'plugins_applied' => $match['plugins_applied'],
        ]);
    }

    /** GET /gateway */
    public function page(): \Illuminate\View\View
    {
        return view('gateway', [
            'clients'      => $this->clientRegistry(),
            'routingRules' => $this->routingRules(),
        ]);
    }

    // -------------------------------------------------------------------------

    private function clientRegistry(): array
    {
        return [
            [
                'client_type'     => 'admin-panel',
                'description'     => 'React-based back-office panel for platform administrators',
                'base_path'       => '/backoffice',
                'upstream_module' => 'central-core',
                'upstream_host'   => 'central-core:8080',
                'plugins_applied' => ['jwt', 'rate-limiting', 'cors'],
                'required_realm'  => 'admin',
            ],
            [
                'client_type'     => 'vendor-panel',
                'description'     => 'React seller/vendor panel — product management, orders, earnings',
                'base_path'       => '/seller-panel',
                'upstream_module' => 'central-core',
                'upstream_host'   => 'central-core:8080',
                'plugins_applied' => ['jwt', 'rate-limiting', 'cors'],
                'required_realm'  => 'vendor',
            ],
            [
                'client_type'     => 'customer-app',
                'description'     => 'Flutter customer mobile app — browse, order, track',
                'base_path'       => '/api/v1/orders',
                'upstream_module' => 'order',
                'upstream_host'   => 'order-service:8080',
                'plugins_applied' => ['jwt', 'rate-limiting', 'cors'],
                'required_realm'  => 'customer',
            ],
            [
                'client_type'     => 'vendor-app',
                'description'     => 'Flutter vendor mobile app — receive and manage orders',
                'base_path'       => '/api/v1/vendor',
                'upstream_module' => 'central-core',
                'upstream_host'   => 'central-core:8080',
                'plugins_applied' => ['jwt', 'rate-limiting', 'cors'],
                'required_realm'  => 'vendor',
            ],
            [
                'client_type'     => 'delivery-app',
                'description'     => 'Flutter delivery rider app — trip tracking, pickup/drop, earnings',
                'base_path'       => '/api/v1/rideshare',
                'upstream_module' => 'rideshare',
                'upstream_host'   => 'rideshare-service:8080',
                'plugins_applied' => ['jwt', 'rate-limiting', 'cors'],
                'required_realm'  => 'delivery',
            ],
            [
                'client_type'     => 'classified',
                'description'     => 'React classified listings panel — post and browse classified ads',
                'base_path'       => '/classified',
                'upstream_module' => 'catalog',
                'upstream_host'   => 'catalog-service:8080',
                'plugins_applied' => ['jwt', 'rate-limiting', 'cors'],
                'required_realm'  => 'customer',
            ],
            [
                'client_type'     => 'react-user-website',
                'description'     => 'React customer-facing storefront website',
                'base_path'       => '/web',
                'upstream_module' => 'central-core',
                'upstream_host'   => 'central-core:8080',
                'plugins_applied' => ['rate-limiting', 'cors'],
                'required_realm'  => null,
            ],
        ];
    }

    private function routingRules(): array
    {
        return [
            ['path_prefix' => '/backoffice',       'upstream_host' => 'central-core:8080',      'upstream_module' => 'central-core', 'client_type' => 'admin-panel'],
            ['path_prefix' => '/seller-panel',     'upstream_host' => 'central-core:8080',      'upstream_module' => 'central-core', 'client_type' => 'vendor-panel'],
            ['path_prefix' => '/api/v1/orders',    'upstream_host' => 'order-service:8080',     'upstream_module' => 'order',        'client_type' => 'customer-app'],
            ['path_prefix' => '/api/v1/vendor',    'upstream_host' => 'central-core:8080',      'upstream_module' => 'central-core', 'client_type' => 'vendor-app'],
            ['path_prefix' => '/api/v1/rideshare', 'upstream_host' => 'rideshare-service:8080', 'upstream_module' => 'rideshare',    'client_type' => 'delivery-app'],
            ['path_prefix' => '/classified',       'upstream_host' => 'catalog-service:8080',   'upstream_module' => 'catalog',      'client_type' => 'classified'],
            ['path_prefix' => '/web',              'upstream_host' => 'central-core:8080',      'upstream_module' => 'central-core', 'client_type' => 'react-user-website'],
            ['path_prefix' => '/api/v1/auth',      'upstream_host' => 'central-core:8080',      'upstream_module' => 'central-core', 'client_type' => 'internal'],
            ['path_prefix' => '/api/v1/modules',   'upstream_host' => 'central-core:8080',      'upstream_module' => 'central-core', 'client_type' => 'internal'],
            ['path_prefix' => '/api/v1/audit',     'upstream_host' => 'central-core:8080',      'upstream_module' => 'central-core', 'client_type' => 'internal'],
            ['path_prefix' => '/api/v1/ai',        'upstream_host' => 'ai-service:8080',        'upstream_module' => 'ai',           'client_type' => 'internal'],
            ['path_prefix' => '/api/v1/gateway',   'upstream_host' => 'central-core:8080',      'upstream_module' => 'central-core', 'client_type' => 'internal'],
            ['path_prefix' => '/health',           'upstream_host' => 'central-core:8080',      'upstream_module' => 'central-core', 'client_type' => 'probe'],
        ];
    }

    private function resolveUpstream(string $path): ?array
    {
        $rules = $this->routingRules();
        usort($rules, fn($a, $b) => strlen($b['path_prefix']) <=> strlen($a['path_prefix']));

        foreach ($rules as $rule) {
            if (str_starts_with($path, $rule['path_prefix'])) {
                return array_merge($rule, ['plugins_applied' => ['jwt', 'rate-limiting', 'cors']]);
            }
        }

        return null;
    }
}
