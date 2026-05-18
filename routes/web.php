<?php

use App\Http\Controllers\ArchitectureController;
use App\Models\Module;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('landing');
});

Route::get('/architecture', [ArchitectureController::class, 'view']);
Route::get('/architecture/data-ownership', [ArchitectureController::class, 'dataOwnershipPage']);
Route::get('/architecture/api-contracts',  [ArchitectureController::class, 'apiContractsPage']);

// Keycloak multi-realm auth demo page (F2)
Route::get('/auth', function () {
    return view('auth');
});

// Health, readiness, and liveness probes at root paths (no /api prefix) — Story S20
Route::get('/health', [\App\Http\Controllers\HealthController::class, 'index']);
Route::get('/ready',  [\App\Http\Controllers\HealthController::class, 'ready']);
Route::get('/live',   [\App\Http\Controllers\HealthController::class, 'live']);
Route::get('/health-dashboard', [\App\Http\Controllers\HealthController::class, 'dashboard']);

Route::get('/gateway', [\App\Http\Controllers\GatewayController::class, 'page']);

// Module Registry status dashboard — all 7 registered modules with health badges
Route::get('/registry', function () {
    $modules = Module::orderBy('name')->get();
    return view('registry', ['modules' => $modules]);
});

// Load test results report page (F25)
Route::get('/quality/load-test', [\App\Http\Controllers\QualityController::class, 'loadTestPage']);
Route::get('/quality/pentest', [\App\Http\Controllers\QualityController::class, 'pentestPage']);
Route::get('/quality/tests', [\App\Http\Controllers\QualityController::class, 'testsPage']);

// CI/CD pipeline status dashboard (F-CI)
Route::get('/ci', [\App\Http\Controllers\CiController::class, 'view']);
// Audit log dashboard — identity, role, permission, financial, module, system events (F16)
Route::get('/audit', function () {
    return view('audit');
});

// ACL dual-validation documentation page (F-ACL)
Route::get('/acl', function () {
    return view('acl');
});
// Compat — pre-migration path preservation dashboard (Story S10)
Route::get('/compat', [\App\Http\Controllers\CompatController::class, 'page']);

// Environments — Docker Compose multi-environment comparison dashboard (Story S11, F22/F23)
Route::get('/environments', [\App\Http\Controllers\EnvironmentController::class, 'page']);

// Password Migration dashboard — Keycloak strangler-fig (Story S13)
Route::get('/migration', function () {
    return view('migration');
});

// Trace dashboard — Story S14 (gateway-level JWT validation + correlation tracing)
Route::get('/trace', function () {
    return view('trace');
});

// OpenAPI documentation portal — Swagger UI + raw YAML spec
Route::get('/docs', function () {
    return view('docs');
});

Route::get('/openapi.yaml', function () {
    $path = base_path('openapi.yaml');
    if (! file_exists($path)) {
        return response('openapi.yaml not found', 404);
    }
    return response(file_get_contents($path), 200, [
        'Content-Type' => 'application/yaml; charset=utf-8',
    ]);
});

// Cache / Session demo dashboard (Story S17)
Route::get('/cache', function () {
    return view('cache');
});


// Deployment rollback dashboard (F31)
Route::get('/rollback', function () {
    $deployments = \App\Models\Deployment::orderByDesc('deployed_at')->get();
    return view('rollback', ['deployments' => $deployments]);
});

// Event Bus dashboard — RabbitMQ topology + publish form + live event feed (Story S19)
Route::get('/events', function () {
    return view('events');
});

// Operational runbook viewer page (Story 88a2bb33)
Route::get('/runbooks', [\App\Http\Controllers\RunbookController::class, 'page']);

// Service accounts dashboard — list + client_credentials test form (story b34beec7)
Route::get('/service-accounts', function () {
    $accounts = \App\Models\ServiceAccount::orderBy('client_id')->get();
    return view('service-accounts', ['accounts' => $accounts]);
});

// Circuit breaker dashboard — fault isolation grid (Story bf253afd)
Route::get('/circuit', function () {
    $modules = \App\Models\Module::orderBy('slug')->get();
    return view('circuit', ['modules' => $modules]);
});

// Observability — centralized monitoring & alerts (story ec521eba)
Route::get('/metrics',       [\App\Http\Controllers\ObservabilityController::class, 'metrics']);
Route::get('/observability', [\App\Http\Controllers\ObservabilityController::class, 'page']);


// MySQL -> PostgreSQL data migration dashboard (Story 5a7b4244)
Route::get('/migration/data', function () {
    return view('migration-data');
});
