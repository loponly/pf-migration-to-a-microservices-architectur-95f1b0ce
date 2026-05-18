<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * CompatController — pre-migration path preservation audit (Story S10).
 *
 * Provides two API endpoints:
 *   GET /api/v1/compat/preserved-paths  — canonical list of paths Kong must preserve
 *   GET /api/v1/compat/diff             — drift detection vs kong/kong.declarative.yml
 *
 * And one Blade page:
 *   GET /compat                         — HTML table + diff status
 */
class CompatController extends \Illuminate\Routing\Controller
{
    /**
     * GET /api/v1/compat/preserved-paths
     *
     * Returns the canonical list of pre-migration URL prefixes that Kong must
     * continue to route without modification. For each prefix the expected
     * upstream module and response-shape contract are declared.
     */
    public function preservedPaths(): JsonResponse
    {
        return response()->json([
            'preserved_paths' => $this->canonicalPaths(),
            'total'           => count($this->canonicalPaths()),
            'note'            => 'These path prefixes must be present in kong/kong.declarative.yml with identical upstream routing to guarantee zero client breakage during and after the microservices migration.',
        ]);
    }

    /**
     * GET /api/v1/compat/diff
     *
     * Compares the canonical preserved-paths list against routes declared in
     * kong/kong.declarative.yml and reports any drift. A clean baseline has
     * zero drift.
     */
    public function diff(): JsonResponse
    {
        $canonical   = $this->canonicalPaths();
        $kongRoutes  = $this->extractKongPaths();
        $driftItems  = [];

        foreach ($canonical as $entry) {
            $prefix = $entry['path_prefix'];
            $found  = false;

            foreach ($kongRoutes as $kongPath) {
                if ($kongPath === $prefix || str_starts_with($kongPath, rtrim($prefix, '/*'))) {
                    $found = true;
                    break;
                }
            }

            if (! $found) {
                $driftItems[] = [
                    'path_prefix'     => $prefix,
                    'upstream_module' => $entry['upstream_module'],
                    'drift_type'      => 'missing_from_kong',
                    'severity'        => 'high',
                ];
            }
        }

        return response()->json([
            'status'          => count($driftItems) === 0 ? 'clean' : 'drift_detected',
            'total_canonical' => count($canonical),
            'total_kong'      => count($kongRoutes),
            'drift_count'     => count($driftItems),
            'drift'           => $driftItems,
            'kong_config'     => 'kong/kong.declarative.yml',
            'note'            => count($driftItems) === 0
                ? 'All pre-migration paths are present in the Kong declarative config. No client-visible breakage expected.'
                : 'Drift detected. Paths listed in drift[] are missing from Kong config and will cause client errors.',
        ]);
    }

    /**
     * GET /compat — Blade dashboard page.
     */
    public function page(): \Illuminate\View\View
    {
        $canonical  = $this->canonicalPaths();
        $diffResult = json_decode($this->diff()->getContent(), true);

        return view('compat', [
            'paths'      => $canonical,
            'diffResult' => $diffResult,
        ]);
    }

    // -------------------------------------------------------------------------

    /**
     * Canonical list of pre-migration URL prefixes that must be preserved.
     *
     * Derived from the 6amMart monolith client surface:
     *   - React back-office panel  → /backoffice/*
     *   - React seller panel       → /seller-panel/*
     *   - Internal REST v1         → /api/v1/*
     *   - Internal REST v2         → /api/v2/*  (planned; routed to central-core in Phase 1)
     *   - Flutter customer app     → /customer/*  (mapped to /api/v1/orders upstream)
     *   - Flutter vendor app       → /vendor/*    (mapped to /api/v1/vendor upstream)
     *   - Platform admin           → /admin/*     (mapped to /backoffice upstream)
     */
    private function canonicalPaths(): array
    {
        return [
            [
                'path_prefix'     => '/api/v1/*',
                'upstream_module' => 'central-core',
                'upstream_host'   => 'central-core:8080',
                'client'          => 'all-internal',
                'response_contract' => [
                    'format'          => 'application/json',
                    'envelope'        => 'varies per endpoint',
                    'error_shape'     => '{"error": "<code>", "message": "<text>"}',
                    'success_codes'   => [200, 201],
                    'error_codes'     => [400, 401, 403, 404, 422, 500],
                ],
                'notes' => 'Core API namespace. Auth, modules, audit, architecture, gateway, AI, ACL, quality, compat endpoints all live here.',
            ],
            [
                'path_prefix'     => '/api/v2/*',
                'upstream_module' => 'central-core',
                'upstream_host'   => 'central-core:8080',
                'client'          => 'all-internal',
                'response_contract' => [
                    'format'        => 'application/json',
                    'envelope'      => 'versioned response shape (planned)',
                    'success_codes' => [200, 201],
                    'error_codes'   => [400, 401, 403, 404, 422, 500],
                ],
                'notes' => 'Reserved for v2 API namespace. Routes proxied by Kong to central-core in Phase 1 until dedicated v2 service is deployed.',
            ],
            [
                'path_prefix'     => '/backoffice/*',
                'upstream_module' => 'central-core',
                'upstream_host'   => 'central-core:8080',
                'client'          => 'admin-panel',
                'response_contract' => [
                    'format'        => 'text/html + application/json (XHR)',
                    'auth'          => 'JWT Bearer — realm: admin',
                    'success_codes' => [200],
                    'error_codes'   => [401, 403, 500],
                ],
                'notes' => 'React back-office SPA entry point. JWT realm=admin enforced at Kong. Must not change path prefix — bookmarks and SSO redirects hardcoded.',
            ],
            [
                'path_prefix'     => '/seller-panel/*',
                'upstream_module' => 'central-core',
                'upstream_host'   => 'central-core:8080',
                'client'          => 'vendor-panel',
                'response_contract' => [
                    'format'        => 'text/html + application/json (XHR)',
                    'auth'          => 'JWT Bearer — realm: vendor',
                    'success_codes' => [200],
                    'error_codes'   => [401, 403, 500],
                ],
                'notes' => 'React vendor/seller SPA. JWT realm=vendor enforced at Kong. Path must remain identical — mobile deep-links point here.',
            ],
            [
                'path_prefix'     => '/customer/*',
                'upstream_module' => 'order-service',
                'upstream_host'   => 'order-service:8080',
                'client'          => 'customer-app',
                'response_contract' => [
                    'format'        => 'application/json',
                    'auth'          => 'JWT Bearer — realm: customer',
                    'success_codes' => [200, 201],
                    'error_codes'   => [400, 401, 404, 422],
                ],
                'notes' => 'Flutter customer app namespace. Historically under /api/v1/orders; /customer/* is the legacy mobile alias that Kong must preserve via strip_path rewrite to order-service.',
            ],
            [
                'path_prefix'     => '/vendor/*',
                'upstream_module' => 'central-core',
                'upstream_host'   => 'central-core:8080',
                'client'          => 'vendor-app',
                'response_contract' => [
                    'format'        => 'application/json',
                    'auth'          => 'JWT Bearer — realm: vendor',
                    'success_codes' => [200, 201],
                    'error_codes'   => [400, 401, 404, 422],
                ],
                'notes' => 'Flutter vendor mobile app namespace. Legacy alias; Kong maps to /api/v1/vendor upstream on central-core.',
            ],
            [
                'path_prefix'     => '/admin/*',
                'upstream_module' => 'central-core',
                'upstream_host'   => 'central-core:8080',
                'client'          => 'admin-panel',
                'response_contract' => [
                    'format'        => 'application/json',
                    'auth'          => 'JWT Bearer — realm: admin',
                    'success_codes' => [200, 201],
                    'error_codes'   => [401, 403, 404, 500],
                ],
                'notes' => 'Platform administrator REST alias. SSO redirects and internal scripts use /admin/* as shorthand for backoffice API calls.',
            ],
        ];
    }

    /**
     * Parse the Kong declarative YAML and extract all declared paths.
     * Uses simple regex — avoids a YAML parser dependency in Phase Zero.
     */
    private function extractKongPaths(): array
    {
        $configPath = base_path('kong/kong.declarative.yml');

        if (! file_exists($configPath)) {
            return [];
        }

        $content = file_get_contents($configPath);
        $paths   = [];

        // Match lines like:  - /api/v1/auth
        if (preg_match_all('/^\s+-\s+(\/[^\s#]+)/m', $content, $matches)) {
            foreach ($matches[1] as $raw) {
                $trimmed = trim($raw);
                if ($trimmed !== '' && str_starts_with($trimmed, '/')) {
                    $paths[] = $trimmed;
                }
            }
        }

        return array_unique($paths);
    }
}
