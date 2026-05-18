<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * EnvironmentController — multi-environment Docker Compose configuration (Story S11 / F22, F23).
 *
 * Returns the three runtime environments (Dev, Staging, Production) with their
 * compose file references and per-environment configuration differences.
 */
class EnvironmentController extends \Illuminate\Routing\Controller
{
    private const ENVIRONMENTS = [
        [
            'name'         => 'dev',
            'label'        => 'Development',
            'compose_file' => 'docker-compose.dev.yml',
            'env_file'     => '.env.dev',
            'description'  => 'Local development environment with source volume mounts and debug logging.',
            'config'       => [
                'app_env'           => 'local',
                'app_debug'         => true,
                'log_level'         => 'debug',
                'resource_limits'   => false,
                'volume_mounts'     => true,
                'image_strategy'    => 'build-from-source',
                'kong_admin_listen' => '0.0.0.0:8001',
                'postgres_mode'     => 'single-node',
                'redis_persistence' => false,
                'keycloak_mode'     => 'start-dev',
                'read_replicas'     => 0,
                'restart_policy'    => 'no',
            ],
            'services' => [
                'central-core' => ['image' => 'cc-s11:dev',                        'port' => '8080'],
                'kong'         => ['image' => 'kong:3.7-alpine',                   'port' => '9000, 8001 (admin)'],
                'postgres'     => ['image' => 'postgres:16-alpine',                'port' => '5432'],
                'redis'        => ['image' => 'redis:7-alpine',                    'port' => '6379'],
                'rabbitmq'     => ['image' => 'rabbitmq:3.13-management-alpine',   'port' => '5672, 15672 (mgmt)'],
                'keycloak'     => ['image' => 'quay.io/keycloak/keycloak:24.0',   'port' => '8180'],
            ],
        ],
        [
            'name'         => 'staging',
            'label'        => 'Staging',
            'compose_file' => 'docker-compose.staging.yml',
            'env_file'     => '.env.staging',
            'description'  => 'Staging mirrors Production: pinned image tags, resource limits, no volume mounts.',
            'config'       => [
                'app_env'           => 'staging',
                'app_debug'         => false,
                'log_level'         => 'warning',
                'resource_limits'   => true,
                'volume_mounts'     => false,
                'image_strategy'    => 'pinned-registry-tag',
                'kong_admin_listen' => '127.0.0.1:8001',
                'postgres_mode'     => 'single-node',
                'redis_persistence' => true,
                'keycloak_mode'     => 'start --optimized',
                'read_replicas'     => 0,
                'restart_policy'    => 'unless-stopped',
            ],
            'services' => [
                'central-core' => ['image' => 'ghcr.io/6ammart/central-core:staging-latest', 'port' => '8080'],
                'kong'         => ['image' => 'kong:3.7-alpine',                             'port' => '9000'],
                'postgres'     => ['image' => 'postgres:16-alpine',                          'port' => 'internal'],
                'redis'        => ['image' => 'redis:7-alpine',                              'port' => 'internal'],
                'rabbitmq'     => ['image' => 'rabbitmq:3.13-management-alpine',             'port' => 'internal'],
                'keycloak'     => ['image' => 'quay.io/keycloak/keycloak:24.0',             'port' => '8180 (internal)'],
            ],
        ],
        [
            'name'         => 'production',
            'label'        => 'Production',
            'compose_file' => 'docker-compose.production.yml',
            'env_file'     => '.env.production',
            'description'  => 'Production: strictest limits, WAL-enabled Postgres primary, read-replica hints, restart=always.',
            'config'       => [
                'app_env'           => 'production',
                'app_debug'         => false,
                'log_level'         => 'error',
                'resource_limits'   => true,
                'volume_mounts'     => false,
                'image_strategy'    => 'immutable-sha-tag',
                'kong_admin_listen' => '127.0.0.1:8001',
                'postgres_mode'     => 'wal-logical + replica hints',
                'redis_persistence' => true,
                'keycloak_mode'     => 'start --optimized (no import)',
                'read_replicas'     => 1,
                'restart_policy'    => 'always',
            ],
            'services' => [
                'central-core'    => ['image' => 'ghcr.io/6ammart/central-core:<sha>',    'port' => '8080'],
                'kong'            => ['image' => 'kong:3.7-alpine',                        'port' => '9000, 9443 (TLS)'],
                'postgres-primary'=> ['image' => 'postgres:16-alpine',                     'port' => 'internal'],
                'redis'           => ['image' => 'redis:7-alpine',                         'port' => 'internal'],
                'rabbitmq'        => ['image' => 'rabbitmq:3.13-management-alpine',        'port' => 'internal'],
                'keycloak'        => ['image' => 'quay.io/keycloak/keycloak:24.0',        'port' => 'internal'],
            ],
        ],
    ];

    /** GET /api/v1/environments */
    public function index(): JsonResponse
    {
        return response()->json([
            'environments'   => self::ENVIRONMENTS,
            'total'          => count(self::ENVIRONMENTS),
            'note'           => 'Compose files are at the repository root. Use --env-file <env_file> when running compose.',
            'usage_examples' => [
                'dev'        => 'docker compose -f docker-compose.dev.yml --env-file .env.dev up',
                'staging'    => 'docker compose -f docker-compose.staging.yml --env-file .env.staging up -d',
                'production' => 'docker compose -f docker-compose.production.yml --env-file .env.production up -d',
            ],
        ]);
    }

    /** GET /environments — Blade page: 3-column side-by-side comparison */
    public function page(): \Illuminate\View\View
    {
        return view('environments', [
            'environments' => self::ENVIRONMENTS,
        ]);
    }
}
