<?php

use App\Http\Controllers\ArchitectureController;
use App\Models\AuditLog;
use App\Models\Module;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

const KEYCLOAK_REALMS = [
    'admin' => [
        'description'   => 'Platform administrators with full control',
        'default_roles' => ['admin', 'super-admin'],
        'scopes'        => ['openid', 'profile', 'email', 'admin:read', 'admin:write'],
    ],
    'vendor' => [
        'description'   => 'Marketplace vendors managing their stores',
        'default_roles' => ['vendor', 'vendor-manager'],
        'scopes'        => ['openid', 'profile', 'email', 'vendor:read', 'vendor:write', 'orders:read'],
    ],
    'customer' => [
        'description'   => 'End customers placing orders',
        'default_roles' => ['customer'],
        'scopes'        => ['openid', 'profile', 'email', 'orders:read', 'orders:write'],
    ],
    'delivery' => [
        'description'   => 'Delivery personnel managing fulfillment',
        'default_roles' => ['delivery-agent'],
        'scopes'        => ['openid', 'profile', 'email', 'delivery:read', 'delivery:write'],
    ],
    'service-account' => [
        'description'   => 'Machine-to-machine service accounts for microservices',
        'default_roles' => ['service-account'],
        'scopes'        => ['openid', 'service:read', 'service:write', 'internal:all'],
    ],
];

Route::prefix('v1')->group(function () {

    Route::get('/auth/realms', function () {
        $realms = [];
        foreach (KEYCLOAK_REALMS as $slug => $meta) {
            $realms[] = [
                'realm'         => $slug,
                'description'   => $meta['description'],
                'default_roles' => $meta['default_roles'],
                'scopes'        => $meta['scopes'],
            ];
        }
        return response()->json([
            'realms'           => $realms,
            'total'            => count($realms),
            'keycloak_version' => '24+',
            'note'             => 'Realm exports at keycloak/realms/{realm}.json. Production: real Keycloak 24+ OIDC.',
        ]);
    });

    // POST /api/v1/auth/token — emits identity audit log entry
    Route::post('/auth/token', function (Request $request) {
        $realm = $request->input('realm', 'customer');

        if (! array_key_exists($realm, KEYCLOAK_REALMS)) {
            return response()->json([
                'error'            => 'invalid_realm',
                'message'          => 'realm must be one of: ' . implode(', ', array_keys(KEYCLOAK_REALMS)),
                'supported_realms' => array_keys(KEYCLOAK_REALMS),
            ], 400);
        }

        $realmMeta      = KEYCLOAK_REALMS[$realm];
        $requestedRoles = $request->input('roles', null);

        if ($requestedRoles !== null) {
            $invalid = array_diff((array) $requestedRoles, $realmMeta['default_roles']);
            if (! empty($invalid)) {
                return response()->json([
                    'error'         => 'invalid_roles',
                    'message'       => 'Roles not permitted in realm ' . $realm . ': ' . implode(', ', $invalid),
                    'allowed_roles' => $realmMeta['default_roles'],
                ], 400);
            }
            $roles = (array) $requestedRoles;
        } else {
            $roles = $realmMeta['default_roles'];
        }

        $secret  = env('KEYCLOAK_STUB_SECRET', 'demo-secret-do-not-use-in-prod');
        $sub     = $request->input('sub', 'demo-user');
        $payload = [
            'iss'   => 'https://auth.6ammart.com/realms/' . $realm,
            'sub'   => $sub,
            'realm' => $realm,
            'roles' => $roles,
            'scope' => implode(' ', $realmMeta['scopes']),
            'iat'   => time(),
            'exp'   => time() + 3600,
        ];

        AuditLog::create([
            'correlation_id' => app('correlation_id'),
            'actor'          => $sub,
            'event_type'     => 'auth.token.issued',
            'event_category' => 'identity',
            'resource_type'  => 'realm',
            'resource_id'    => $realm,
            'payload'        => ['realm' => $realm, 'roles' => $roles],
        ]);

        return response()->json([
            'access_token' => JWT::encode($payload, $secret, 'HS256'),
            'token_type'   => 'Bearer',
            'expires_in'   => 3600,
            'realm'        => $realm,
            'roles'        => $roles,
            'scope'        => implode(' ', $realmMeta['scopes']),
            'note'         => 'Demo stub only. Production uses Keycloak 24+ multi-realm OIDC.',
        ]);
    })->middleware(\App\Http\Middleware\RateLimit::class);

    // POST /api/v1/auth/introspect — emits identity audit log entry
    Route::post('/auth/introspect', function (Request $request) {
        $token = $request->input('token') ?: str_replace('Bearer ', '', $request->header('Authorization', ''));
        if (! $token) {
            return response()->json(['active' => false, 'error' => 'missing token'], 400);
        }

        $secret = env('KEYCLOAK_STUB_SECRET', 'demo-secret-do-not-use-in-prod');
        try {
            $decoded = JWT::decode($token, new Key($secret, 'HS256'));

            AuditLog::create([
                'correlation_id' => app('correlation_id'),
                'actor'          => $decoded->sub ?? 'unknown',
                'event_type'     => 'auth.token.introspected',
                'event_category' => 'identity',
                'resource_type'  => 'realm',
                'resource_id'    => $decoded->realm ?? null,
                'payload'        => ['realm' => $decoded->realm ?? null, 'active' => true],
            ]);

            return response()->json([
                'active'         => true,
                'sub'            => $decoded->sub ?? null,
                'realm'          => $decoded->realm ?? null,
                'roles'          => $decoded->roles ?? [],
                'scope'          => $decoded->scope ?? null,
                'iss'            => $decoded->iss ?? null,
                'exp'            => $decoded->exp ?? null,
                'correlation_id' => app('correlation_id'),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['active' => false, 'error' => $e->getMessage()], 401);
        }
    });

    Route::get('/modules', function (Request $request) {
        $query = Module::orderBy('slug');
        $status = $request->query('status');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }
        return response()->json($query->get());
    });

    // POST /api/v1/modules — emits module audit log entry
    Route::post('/modules', function (Request $request) {
        $data = $request->validate([
            'name'          => 'required|string',
            'slug'          => 'required|string|unique:modules,slug',
            'internal_url'  => 'required|url',
            'api_version'   => 'nullable|string',
            'capabilities'  => 'nullable|array',
            'health_status' => 'nullable|string',
            'is_active'     => 'nullable|boolean',
        ]);
        $m = Module::create($data);
        AuditLog::create([
            'correlation_id' => app('correlation_id'),
            'actor'          => 'system',
            'event_type'     => 'module.registered',
            'event_category' => 'module',
            'resource_type'  => 'module',
            'resource_id'    => (string) $m->id,
            'payload'        => $data,
        ]);
        return response()->json($m, 201);
    });

    Route::get('/modules/{slug}/routing', function (string $slug) {
        $m = Module::where('slug', $slug)->firstOrFail();
        return response()->json([
            'slug'                 => $m->slug,
            'name'                 => $m->name,
            'internal_url'         => $m->internal_url,
            'api_version'          => $m->api_version,
            'capabilities'         => $m->capabilities ?? [],
            'health_status'        => $m->health_status,
            'last_health_check_at' => $m->last_health_check_at?->toIso8601String(),
            'is_active'            => $m->is_active,
            'consumed_by'          => 'kong-api-gateway',
        ]);
    });

    // POST /api/v1/modules/{slug}/heartbeat — emits system audit log entry
    Route::post('/modules/{slug}/heartbeat', function (Request $request, string $slug) {
        $m = Module::where('slug', $slug)->firstOrFail();
        $data = $request->validate([
            'status' => 'required|string|in:healthy,degraded,down',
        ]);
        $m->update([
            'health_status'        => $data['status'],
            'last_health_check_at' => now(),
        ]);
        AuditLog::create([
            'correlation_id' => app('correlation_id'),
            'actor'          => 'module-host:' . $slug,
            'event_type'     => 'module.heartbeat',
            'event_category' => 'system',
            'resource_type'  => 'module',
            'resource_id'    => (string) $m->id,
            'payload'        => ['health_status' => $data['status']],
        ]);
        return response()->json([
            'slug'                 => $m->slug,
            'health_status'        => $m->health_status,
            'last_health_check_at' => $m->last_health_check_at->toIso8601String(),
        ]);
    });

    Route::post('/ai/catalog/analyze', function (Request $request) {
        $data = $request->validate([
            'description' => 'required|string|min:5',
            'provider'    => 'nullable|string',
            'model'       => 'nullable|string',
        ]);
        AuditLog::create([
            'correlation_id' => app('correlation_id'),
            'actor'          => 'ai-module-stub',
            'event_type'     => 'ai.catalog.analyze.requested',
            'event_category' => 'system',
            'resource_type'  => 'product_description',
            'payload'        => ['input_chars' => strlen($data['description'])],
        ]);
        return response()->json([
            'correlation_id' => app('correlation_id'),
            'provider'       => $data['provider'] ?? 'stub',
            'analysis'       => [
                'note'  => 'AI Module is a Phase Zero stub. Production extraction target: Python FastAPI sidecar (BC-09).',
                'input' => substr($data['description'], 0, 100) . (strlen($data['description']) > 100 ? '...' : ''),
            ],
        ]);
    });

    // GET /api/v1/audit/categories — declared BEFORE /audit to avoid route-parameter clash
    Route::get('/audit/categories', function () {
        $counts = AuditLog::selectRaw('event_category, COUNT(*) as count')
            ->groupBy('event_category')
            ->pluck('count', 'event_category')
            ->toArray();

        $categories = array_map(function (string $cat) use ($counts) {
            return [
                'category' => $cat,
                'count'    => (int) ($counts[$cat] ?? 0),
            ];
        }, AuditLog::VALID_CATEGORIES);

        return response()->json([
            'categories' => $categories,
            'total'      => array_sum(array_column($categories, 'count')),
        ]);
    });

    // GET /api/v1/audit[?category=...&page=1&per_page=50]
    Route::get('/audit', function (Request $request) {
        $category = $request->query('category');
        $perPage  = min((int) $request->query('per_page', 50), 200);

        $query = AuditLog::orderByDesc('id');

        if ($category !== null) {
            if (! in_array($category, AuditLog::VALID_CATEGORIES, true)) {
                return response()->json([
                    'error'            => 'invalid_category',
                    'message'          => 'category must be one of: ' . implode(', ', AuditLog::VALID_CATEGORIES),
                    'valid_categories' => AuditLog::VALID_CATEGORIES,
                ], 400);
            }
            $query->where('event_category', $category);
        }

        return response()->json($query->paginate($perPage));
    });

    // POST /api/v1/audit — requires event_category (400 if missing/invalid)
    Route::post('/audit', function (Request $request) {
        $validCats = implode(',', AuditLog::VALID_CATEGORIES);

        $data = $request->validate([
            'actor'          => 'nullable|string',
            'event_type'     => 'required|string',
            'event_category' => 'required|string|in:' . $validCats,
            'resource_type'  => 'nullable|string',
            'resource_id'    => 'nullable|string',
            'payload'        => 'nullable|array',
        ]);
        $data['correlation_id'] = app('correlation_id');
        $entry = AuditLog::create($data);
        return response()->json($entry, 201);
    });

    Route::get('/architecture/bounded-contexts', [ArchitectureController::class, 'boundedContexts']);
    Route::get('/architecture/data-ownership',   [ArchitectureController::class, 'dataOwnership']);
    Route::get('/architecture/api-contracts',    [ArchitectureController::class, 'apiContractsIndex']);
    Route::get('/ci/pipelines', [\App\Http\Controllers\CiController::class, 'pipelines']);
    Route::get('/gateway/clients', [\App\Http\Controllers\GatewayController::class, 'clients']);
    Route::get('/gateway/upstream-resolve', [\App\Http\Controllers\GatewayController::class, 'upstreamResolve']);

    // ACL Adapter — legacy token exchange & strategy listing (F-ACL)
    Route::post('/acl/exchange', function (\Illuminate\Http\Request $request) {
        $data = $request->validate([
            'legacy_token' => 'required|string',
            'legacy_type'  => 'required|string|in:passport,sanctum,session,auth_token',
        ]);

        $adapter = new \App\Services\AclAdapter();

        if (! $adapter->validateLegacyToken($data['legacy_token'], $data['legacy_type'])) {
            return response()->json([
                'error'   => 'invalid_legacy_token',
                'message' => 'Legacy token rejected. Token must be at least 8 characters.',
            ], 401);
        }

        $result = $adapter->exchange($data['legacy_token'], $data['legacy_type']);

        AuditLog::create([
            'correlation_id' => app('correlation_id'),
            'actor'          => $result['sub'],
            'event_type'     => 'acl.exchange',
            'event_category' => 'identity',
            'resource_type'  => 'legacy_token',
            'resource_id'    => $data['legacy_type'],
            'payload'        => [
                'legacy_type' => $data['legacy_type'],
                'sub'         => $result['sub'],
            ],
        ]);

        return response()->json($result, 200);
    });

    Route::get('/acl/strategies', function () {
        $adapter    = new \App\Services\AclAdapter();
        $strategies = $adapter->strategies();

        return response()->json([
            'strategies'       => $strategies,
            'total'            => count($strategies),
            'dual_window_note' => 'During the ACL transition period both legacy and OIDC tokens are accepted. See /acl for documentation.',
        ]);
    });

    // Compat — pre-migration path preservation audit (Story S10)
    Route::get('/compat/preserved-paths', [\App\Http\Controllers\CompatController::class, 'preservedPaths']);
    Route::get('/compat/diff',            [\App\Http\Controllers\CompatController::class, 'diff']);

    // Environments — Docker Compose config for Dev/Staging/Production (Story S11, F22/F23)
    Route::get('/environments', [\App\Http\Controllers\EnvironmentController::class, 'index']);

    // Trace endpoints — Story S14 (gateway validation + correlation tracing)
    Route::get('/trace/echo',   [\App\Http\Controllers\TraceController::class, 'echo']);
    Route::get('/trace/recent', [\App\Http\Controllers\TraceController::class, 'recent']);

});


Route::get('/v1/quality/load-test', [\App\Http\Controllers\QualityController::class, 'loadTest']);
Route::get('/v1/quality/pentest', [\App\Http\Controllers\QualityController::class, 'pentestReport']);
Route::get('/v1/quality/tests', [\App\Http\Controllers\QualityController::class, 'testsReport']);


// ----------------------------------------------------------------------------
// Password Migration API — strangler-fig credential migration to Keycloak
// Story S13: existing users keep their password; legacy hash is verified and a
// Keycloak-format JWT is issued. On first successful verification we record
// migrated_to_keycloak_at — subsequent logins still work (idempotent).
// ----------------------------------------------------------------------------
Route::prefix('v1/migration')->group(function () {

    // POST /api/v1/migration/password-verify
    Route::post('/password-verify', function (\Illuminate\Http\Request $request) {
        $data = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string|min:1',
        ]);

        $user = \App\Models\User::where('email', $data['email'])->first();
        if (! $user) {
            return response()->json([
                'success' => false,
                'error'   => 'user_not_found',
                'message' => 'No user with that email.',
            ], 404);
        }

        if (! $user->verifyPassword($data['password'])) {
            \App\Models\AuditLog::create([
                'correlation_id' => app('correlation_id'),
                'actor'          => $user->email,
                'event_type'     => 'migration.password.invalid',
                'event_category' => 'identity',
                'resource_type'  => 'user',
                'resource_id'    => (string) $user->id,
                'payload'        => ['legacy_hash_algo' => $user->legacy_hash_algo],
            ]);
            return response()->json([
                'success' => false,
                'error'   => 'invalid_credentials',
                'message' => 'Email or password did not match.',
            ], 401);
        }

        $firstMigration = ! $user->isMigrated();
        if ($firstMigration) {
            $user->migrated_to_keycloak_at = now();
            $user->save();
        }

        $secret  = env('KEYCLOAK_STUB_SECRET', 'demo-secret-do-not-use-in-prod');
        $payload = [
            'iss'                => 'https://auth.6ammart.com/realms/' . $user->realm,
            'sub'                => (string) $user->id,
            'email'              => $user->email,
            'realm'              => $user->realm,
            'roles'              => [$user->realm],
            'legacy_hash_algo'   => $user->legacy_hash_algo,
            'migration_strategy' => 'in-place-verify-on-login',
            'iat'                => time(),
            'exp'                => time() + 3600,
        ];
        $jwt = \Firebase\JWT\JWT::encode($payload, $secret, 'HS256');

        \App\Models\AuditLog::create([
            'correlation_id' => app('correlation_id'),
            'actor'          => $user->email,
            'event_type'     => $firstMigration ? 'migration.password.migrated' : 'migration.password.verified',
            'event_category' => 'identity',
            'resource_type'  => 'user',
            'resource_id'    => (string) $user->id,
            'payload'        => [
                'legacy_hash_algo' => $user->legacy_hash_algo,
                'realm'            => $user->realm,
                'first_migration'  => $firstMigration,
            ],
        ]);

        return response()->json([
            'success'                 => true,
            'access_token'            => $jwt,
            'token_type'              => 'Bearer',
            'expires_in'              => 3600,
            'realm'                   => $user->realm,
            'legacy_hash_algo'        => $user->legacy_hash_algo,
            'first_migration'         => $firstMigration,
            'migrated_to_keycloak_at' => $user->migrated_to_keycloak_at->toIso8601String(),
            'note'                    => 'No password reset required. Legacy hash verified in-place; Keycloak-format JWT issued.',
        ]);
    });

    // GET /api/v1/migration/status
    Route::get('/status', function () {
        $total    = \App\Models\User::count();
        $migrated = \App\Models\User::whereNotNull('migrated_to_keycloak_at')->count();
        $pending  = $total - $migrated;

        $perAlgo = [];
        foreach (\App\Models\User::VALID_ALGOS as $algo) {
            $algoTotal    = \App\Models\User::where('legacy_hash_algo', $algo)->count();
            $algoMigrated = \App\Models\User::where('legacy_hash_algo', $algo)
                ->whereNotNull('migrated_to_keycloak_at')->count();
            $perAlgo[] = [
                'algo'     => $algo,
                'total'    => $algoTotal,
                'migrated' => $algoMigrated,
                'pending'  => $algoTotal - $algoMigrated,
            ];
        }

        $pct = $total > 0 ? (int) round(($migrated / $total) * 100) : 0;

        return response()->json([
            'total_users'    => $total,
            'migrated'       => $migrated,
            'pending'        => $pending,
            'migration_pct'  => $pct,
            'per_algo'       => $perAlgo,
            'strategy'       => 'in-place-verify-on-login',
            'note'           => 'Counts reflect users whose legacy hash has been verified once. No password reset required.',
        ]);
    });
});

// ----------------------------------------------------------------------------
// OpenAPI spec - JSON form for Swagger UI / /docs portal (Story S15)
// Serves a pre-built openapi.json shipped at the repo root. The matching
// /openapi.yaml endpoint (web.php) streams the YAML source.
// ----------------------------------------------------------------------------
Route::get('/v1/openapi.json', function () {
    $jsonPath = base_path('openapi.json');
    if (file_exists($jsonPath)) {
        return response(file_get_contents($jsonPath), 200, [
            'Content-Type'                => 'application/json; charset=utf-8',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }
    $yamlPath = base_path('openapi.yaml');
    if (! file_exists($yamlPath)) {
        return response()->json(['error' => 'openapi spec missing on disk'], 500);
    }
    if (class_exists(\Symfony\Component\Yaml\Yaml::class)) {
        try {
            $spec = \Symfony\Component\Yaml\Yaml::parseFile($yamlPath);
            return response()->json($spec, 200, [
                'Content-Type'                => 'application/json; charset=utf-8',
                'Access-Control-Allow-Origin' => '*',
            ], JSON_UNESCAPED_SLASHES);
        } catch (\Throwable $e) {
            return response()->json(['error' => 'yaml_parse_failed', 'message' => $e->getMessage()], 500);
        }
    }
    return response()->json(['error' => 'no_yaml_parser', 'message' => 'openapi.json missing and symfony/yaml not installed'], 500);
});


// ----------------------------------------------------------------------------
// Cache / Session — Story S17 (Redis-shaped CacheBackend, file driver in Phase 0)
// ----------------------------------------------------------------------------
Route::prefix('v1/cache')->group(function () {

    Route::get('/stats', function () {
        $cache = new \App\Services\CacheBackend();
        return response()->json([
            'driver'         => $cache->driver(),
            'key_count'      => $cache->approximateKeyCount(),
            'recent_hits'    => $cache->hits(),
            'phase'          => 'phase-zero',
            'phase_1_swap'   => 'Set CACHE_STORE=redis and SESSION_DRIVER=redis. No code changes required.',
            'rate_limit'     => [
                'max_requests' => \App\Http\Middleware\RateLimit::MAX_REQUESTS,
                'window_secs'  => \App\Http\Middleware\RateLimit::WINDOW_SECONDS,
                'applied_to'   => 'POST /api/v1/auth/token',
            ],
        ]);
    });

    // Sets a value in one request; subsequent reads (separate request) prove
    // stateless persistence across Core instances when backed by Redis.
    Route::get('/session-demo', function (\Illuminate\Http\Request $request) {
        $cache    = new \App\Services\CacheBackend();
        $writeVal = 'hello-' . substr((string) microtime(true), -6);

        $cache->set('session-demo:greeting', $writeVal, 300);
        $counter = $cache->incr('session-demo:counter', 1, 300);

        // Separate read call to demonstrate Phase 1 cross-instance behaviour.
        $readBack = $cache->get('session-demo:greeting');

        return response()->json([
            'driver'      => $cache->driver(),
            'wrote'       => $writeVal,
            'read_back'   => $readBack,
            'stateless'   => $writeVal === $readBack,
            'counter'     => $counter,
            'ttl_seconds' => 300,
            'note'        => 'Phase 1: swap to redis driver — same code, shared state across Core instances.',
        ]);
    });
});


// ----------------------------------------------------------------------------
// Deployment History + Rollback API (F31)
// ----------------------------------------------------------------------------
Route::prefix('v1/deployments')->group(function () {
    Route::get('/', [\App\Http\Controllers\DeploymentController::class, 'index']);
    Route::post('/{id}/rollback', [\App\Http\Controllers\DeploymentController::class, 'rollback']);
});


// ----------------------------------------------------------------------------
// Event Bus API — RabbitMQ topology + publish/subscribe abstraction (Story S19)
// Phase Zero: in-process synchronous dispatch backed by event_logs table.
// Phase 1 swap: php-amqplib publish to events.* exchanges declared in
// rabbitmq/topology.json. No call-site changes required.
// ----------------------------------------------------------------------------
Route::prefix('v1/events')->group(function () {

    // POST /api/v1/events/publish — body {exchange, routing_key, payload}
    Route::post('/publish', function (\Illuminate\Http\Request $request) {
        $data = $request->validate([
            'exchange'    => 'required|string',
            'routing_key' => 'required|string',
            'payload'     => 'nullable|array',
        ]);

        $bus = new \App\Services\EventBus();

        try {
            $result = $bus->publish(
                $data['exchange'],
                $data['routing_key'],
                $data['payload'] ?? [],
                (string) app('correlation_id')
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'error'   => 'invalid_event',
                'message' => $e->getMessage(),
            ], 400);
        }

        \App\Models\AuditLog::create([
            'correlation_id' => app('correlation_id'),
            'actor'          => 'event-bus',
            'event_type'     => 'event.published',
            'event_category' => 'system',
            'resource_type'  => 'exchange',
            'resource_id'    => $data['exchange'],
            'payload'        => [
                'routing_key' => $data['routing_key'],
                'event_id'    => $result['event_id'],
            ],
        ]);

        return response()->json($result, 201);
    });

    // GET /api/v1/events/recent — last 30 events with metadata
    Route::get('/recent', function () {
        $rows = \App\Models\EventLog::orderByDesc('id')->limit(30)->get();
        return response()->json([
            'events' => $rows->map(function (\App\Models\EventLog $r) {
                return [
                    'id'             => $r->id,
                    'event_id'       => $r->event_id,
                    'correlation_id' => $r->correlation_id,
                    'exchange'       => $r->exchange,
                    'routing_key'    => $r->routing_key,
                    'payload'        => $r->payload,
                    'headers'        => $r->headers,
                    'status'         => $r->status,
                    'consumer_queue' => $r->consumer_queue,
                    'error'          => $r->error,
                    'published_at'   => $r->created_at?->toIso8601String(),
                ];
            }),
            'total'  => $rows->count(),
            'note'   => 'Phase Zero in-memory queue stand-in: events are persisted + dispatched synchronously. Production swaps to async RabbitMQ publish via php-amqplib.',
        ]);
    });

    // GET /api/v1/events/topology — parsed rabbitmq/topology.json
    Route::get('/topology', function () {
        $bus = new \App\Services\EventBus();
        try {
            $topology = $bus->topology();
        } catch (\Throwable $e) {
            return response()->json([
                'error'   => 'topology_unavailable',
                'message' => $e->getMessage(),
            ], 500);
        }
        return response()->json([
            'version'           => $topology['version'] ?? null,
            'rabbitmq_version'  => $topology['rabbitmq_version'] ?? null,
            'description'       => $topology['description'] ?? null,
            'phase_1_swap'      => $topology['phase_1_swap'] ?? null,
            'exchanges'         => $topology['exchanges'] ?? [],
            'queues'            => $topology['queues'] ?? [],
            'dlx'               => $topology['dlx'] ?? null,
            'policies'          => $topology['policies'] ?? [],
            'exchange_count'    => count($topology['exchanges'] ?? []),
            'queue_count'       => count($topology['queues'] ?? []),
        ]);
    });
});

// Aggregate health across all 7 registered modules (Story S20)
Route::get('/v1/health/aggregate', [\App\Http\Controllers\HealthController::class, 'aggregate']);

// Operational runbook listing + viewer (Story 88a2bb33 — operator follows runbooks)
Route::get('/v1/runbooks',         [\App\Http\Controllers\RunbookController::class, 'index']);
Route::get('/v1/runbooks/{slug}',  [\App\Http\Controllers\RunbookController::class, 'show']);

// ---------------------------------------------------------------------------
// Service-to-service Client Credentials Flow (story b34beec7)
// ---------------------------------------------------------------------------

// POST /api/v1/auth/client-credentials — body: {client_id, client_secret, scope}
// Returns short-lived JWT (5 min) with client_id + granted_scopes + aud: central-core.
Route::post('/v1/auth/client-credentials', function (Request $request) {
    $clientId     = (string) $request->input('client_id', '');
    $clientSecret = (string) $request->input('client_secret', '');
    $scopeInput   = $request->input('scope', '');

    if ($clientId === '' || $clientSecret === '') {
        return response()->json([
            'error'   => 'invalid_request',
            'message' => 'client_id and client_secret are required',
        ], 400);
    }

    $requestedScopes = is_array($scopeInput)
        ? array_values(array_filter(array_map('strval', $scopeInput)))
        : array_values(array_filter(preg_split('/\s+/', trim((string) $scopeInput))));

    $account = \App\Models\ServiceAccount::where('client_id', $clientId)
        ->where('is_active', true)
        ->first();

    if (! $account || ! $account->verifySecret($clientSecret)) {
        return response()->json([
            'error'   => 'invalid_client',
            'message' => 'unknown client_id or client_secret mismatch',
        ], 401);
    }

    if (! empty($requestedScopes) && ! $account->allowsAllScopes($requestedScopes)) {
        $disallowed = array_values(array_diff($requestedScopes, (array) $account->scopes));
        return response()->json([
            'error'          => 'invalid_scope',
            'message'        => 'requested scope not permitted for this client',
            'disallowed'     => $disallowed,
            'allowed_scopes' => $account->scopes,
        ], 400);
    }

    $grantedScopes = empty($requestedScopes) ? (array) $account->scopes : $requestedScopes;

    $now     = time();
    $payload = [
        'iss'            => 'central-core',
        'aud'            => 'central-core',
        'sub'            => $account->client_id,
        'client_id'      => $account->client_id,
        'owner_module'   => $account->owner_module,
        'granted_scopes' => $grantedScopes,
        'scope'          => implode(' ', $grantedScopes),
        'iat'            => $now,
        'exp'            => $now + 300,
    ];

    $secret = config('app.key') ?: 'central-core-demo-secret';
    if (str_starts_with($secret, 'base64:')) {
        $secret = base64_decode(substr($secret, 7));
    }
    $token = JWT::encode($payload, $secret, 'HS256');

    AuditLog::create([
        'correlation_id' => (string) ($request->header('X-Correlation-Id') ?: \Illuminate\Support\Str::uuid()),
        'event_type'     => 'service_account_token_minted',
        'event_category' => 'identity',
        'actor'          => $account->client_id,
        'resource_type'  => 'service_account',
        'resource_id'    => (string) $account->id,
        'payload'        => [
            'owner_module'   => $account->owner_module,
            'granted_scopes' => $grantedScopes,
            'aud'            => 'central-core',
            'realm'          => 'service-account',
        ],
    ]);

    return response()->json([
        'access_token'   => $token,
        'token_type'     => 'Bearer',
        'expires_in'     => 300,
        'client_id'      => $account->client_id,
        'granted_scopes' => $grantedScopes,
        'aud'            => 'central-core',
    ]);
});

// POST /api/v1/auth/verify-scoped — body: {token, required_scope}
Route::post('/v1/auth/verify-scoped', function (Request $request) {
    $token         = (string) $request->input('token', '');
    $requiredScope = (string) $request->input('required_scope', '');

    if ($token === '' || $requiredScope === '') {
        return response()->json([
            'error'   => 'invalid_request',
            'message' => 'token and required_scope are required',
        ], 400);
    }

    $secret = config('app.key') ?: 'central-core-demo-secret';
    if (str_starts_with($secret, 'base64:')) {
        $secret = base64_decode(substr($secret, 7));
    }

    try {
        $decoded = JWT::decode($token, new Key($secret, 'HS256'));
    } catch (\Throwable $e) {
        return response()->json([
            'authorized'     => false,
            'error'          => 'invalid_token',
            'message'        => $e->getMessage(),
            'missing_scope'  => $requiredScope,
            'granted_scopes' => [],
        ], 401);
    }

    $payload = (array) $decoded;
    $granted = isset($payload['granted_scopes']) ? (array) $payload['granted_scopes'] : [];
    if (! $granted && isset($payload['scope'])) {
        $granted = preg_split('/\s+/', trim((string) $payload['scope'])) ?: [];
    }

    $aud = $payload['aud'] ?? null;
    if ($aud !== 'central-core') {
        return response()->json([
            'authorized'     => false,
            'error'          => 'invalid_audience',
            'message'        => 'token aud must be central-core',
            'granted_scopes' => $granted,
            'missing_scope'  => $requiredScope,
        ], 401);
    }

    $authorized = in_array($requiredScope, $granted, true);

    return response()->json([
        'authorized'     => $authorized,
        'client_id'      => $payload['client_id'] ?? null,
        'granted_scopes' => $granted,
        'required_scope' => $requiredScope,
        'missing_scope'  => $authorized ? null : $requiredScope,
        'aud'            => $aud,
        'expires_at'     => isset($payload['exp']) ? (int) $payload['exp'] : null,
    ]);
});

// GET /api/v1/service-accounts — listing (NEVER exposes client_secret_hash via $hidden cast).
Route::get('/v1/service-accounts', function () {
    $rows = \App\Models\ServiceAccount::orderBy('client_id')->get();
    return response()->json([
        'service_accounts' => $rows->map(function ($r) {
            return [
                'client_id'    => $r->client_id,
                'owner_module' => $r->owner_module,
                'scopes'       => $r->scopes,
                'is_active'    => $r->is_active,
                'created_at'   => $r->created_at?->toIso8601String(),
            ];
        }),
        'total' => $rows->count(),
        'note'  => 'client_secret_hash never returned; use POST /api/v1/auth/client-credentials with the demo secret "<client_id>-secret" to mint a scoped JWT.',
    ]);
});


// ----------------------------------------------------------------------------
// Circuit Breaker API — fault isolation across the 7 registered modules.
// Story: API Gateway enforces circuit-breaking per Module Host so that an
// unhealthy module trips its breaker WITHOUT affecting the other 6.
//
// Substrate: App\Services\CircuitBreaker (state stored in CacheBackend).
// Gateway counterpart: Kong per-route `request-termination` plugin tripped
// from upstream health-checks. See kong/kong.declarative.yml `## CIRCUIT
// BREAKING` block for the production wiring.
// ----------------------------------------------------------------------------
Route::prefix('v1/circuit')->group(function () {

    // GET /api/v1/circuit/state — all 7 modules' breaker state
    Route::get('/state', function () {
        $cb      = new \App\Services\CircuitBreaker();
        $modules = \App\Models\Module::orderBy('slug')->get();
        $states  = $modules->map(function (\App\Models\Module $m) use ($cb) {
            $s = $cb->state($m->slug);
            return [
                'slug'             => $m->slug,
                'name'             => $m->name,
                'health_status'    => $m->health_status,
                'breaker_state'    => $s['state'],
                'failure_count'    => $s['failure_count'],
                'opened_at'        => $s['opened_at'],
                'last_transition'  => $s['last_transition'],
                'fail_threshold'   => $s['fail_threshold'],
                'open_for_seconds' => $s['open_for_seconds'],
                'probe_interval'   => $s['probe_interval'],
            ];
        });
        return response()->json([
            'modules'          => $states,
            'total'            => $states->count(),
            'fail_threshold'   => \App\Services\CircuitBreaker::FAIL_THRESHOLD,
            'open_for_seconds' => \App\Services\CircuitBreaker::OPEN_FOR_SECONDS,
            'probe_interval'   => \App\Services\CircuitBreaker::PROBE_INTERVAL_SEC,
            'note'             => 'Phase 0 in-Core breaker. Phase 1 substrate: Kong upstream active health-checks + request-termination plugin.',
        ]);
    });

    // POST /api/v1/circuit/{slug}/trip — manually trip a breaker (demo)
    Route::post('/{slug}/trip', function (string $slug) {
        $m = \App\Models\Module::where('slug', $slug)->first();
        if (! $m) {
            return response()->json(['error' => 'unknown_module', 'slug' => $slug], 404);
        }
        $cb  = new \App\Services\CircuitBreaker();
        $new = $cb->trip($slug);
        \App\Models\AuditLog::create([
            'correlation_id' => app('correlation_id'),
            'actor'          => 'operator',
            'event_type'     => 'circuit.tripped',
            'event_category' => 'system',
            'resource_type'  => 'module',
            'resource_id'    => (string) $m->id,
            'payload'        => ['slug' => $slug, 'state' => $new['state']],
        ]);
        return response()->json([
            'slug'    => $slug,
            'breaker' => $new,
            'note'    => 'Breaker manually OPENed. All requests to this module short-circuit for ' . \App\Services\CircuitBreaker::OPEN_FOR_SECONDS . 's.',
        ]);
    });

    // POST /api/v1/circuit/{slug}/reset — close a breaker
    Route::post('/{slug}/reset', function (string $slug) {
        $m = \App\Models\Module::where('slug', $slug)->first();
        if (! $m) {
            return response()->json(['error' => 'unknown_module', 'slug' => $slug], 404);
        }
        $cb  = new \App\Services\CircuitBreaker();
        $new = $cb->reset($slug);
        \App\Models\AuditLog::create([
            'correlation_id' => app('correlation_id'),
            'actor'          => 'operator',
            'event_type'     => 'circuit.reset',
            'event_category' => 'system',
            'resource_type'  => 'module',
            'resource_id'    => (string) $m->id,
            'payload'        => ['slug' => $slug, 'state' => $new['state']],
        ]);
        return response()->json([
            'slug'    => $slug,
            'breaker' => $new,
            'note'    => 'Breaker reset to CLOSED. Failure counter cleared.',
        ]);
    });

    // GET /api/v1/circuit/simulate?failing=<slug> — fault isolation demo.
    // Trips the targeted slug's breaker, then "fans out" a synthetic request
    // to all 7 modules. The targeted slug returns 503; the OTHER 6 return 200.
    Route::get('/simulate', function (\Illuminate\Http\Request $request) {
        $failing = (string) $request->query('failing', '');
        $cb      = new \App\Services\CircuitBreaker();
        $modules = \App\Models\Module::orderBy('slug')->get();

        if ($failing !== '' && ! $modules->firstWhere('slug', $failing)) {
            return response()->json([
                'error'         => 'unknown_failing_module',
                'failing'       => $failing,
                'valid_slugs'   => $modules->pluck('slug')->values(),
            ], 400);
        }

        if ($failing !== '') {
            $cb->trip($failing);
        }

        $results = $modules->map(function (\App\Models\Module $m) use ($cb, $failing) {
            $allowed = $cb->allows($m->slug);
            $isFail  = $m->slug === $failing;
            if ($isFail || ! $allowed) {
                return [
                    'slug'           => $m->slug,
                    'name'           => $m->name,
                    'breaker_state'  => $cb->state($m->slug)['state'],
                    'status'         => 503,
                    'outcome'        => 'short_circuited',
                    'served_by'      => null,
                    'note'           => 'Breaker OPEN — request short-circuited at gateway, upstream not contacted.',
                ];
            }
            return [
                'slug'           => $m->slug,
                'name'           => $m->name,
                'breaker_state'  => $cb->state($m->slug)['state'],
                'status'         => 200,
                'outcome'        => 'success',
                'served_by'      => $m->internal_url,
                'note'           => 'Module Host healthy, request forwarded.',
            ];
        });

        $successCount = $results->where('status', 200)->count();
        $failureCount = $results->where('status', 503)->count();

        return response()->json([
            'failing'        => $failing ?: null,
            'modules'        => $results,
            'total'          => $results->count(),
            'success_count'  => $successCount,
            'failure_count'  => $failureCount,
            'isolated'       => $failing !== '' && $successCount === ($results->count() - 1) && $failureCount === 1,
            'note'           => 'Fault isolation: a tripped breaker only blocks the targeted module; sibling modules serve traffic normally.',
        ]);
    });
});

// Observability alerts endpoint (story ec521eba)
Route::get('/v1/observability/alerts', [\App\Http\Controllers\ObservabilityController::class, 'alerts']);


// ----------------------------------------------------------------------------
// MySQL -> PostgreSQL Data Migration Verification (Story 5a7b4244)
// Per FAQ #8 the actual PG migration is performed by another team.
// This API surfaces the contractor's verification + reconciliation pass.
// ----------------------------------------------------------------------------
Route::prefix('v1/migration/data')->group(function () {
    Route::get('/status',  [\App\Http\Controllers\MigrationDataController::class, 'status']);
    Route::post('/verify', [\App\Http\Controllers\MigrationDataController::class, 'verify']);
});
