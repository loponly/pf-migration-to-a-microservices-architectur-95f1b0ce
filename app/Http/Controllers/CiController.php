<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * CiController - CI/CD pipeline metadata (F-CI).
 */
class CiController extends \Illuminate\Routing\Controller
{
    private const WORKFLOWS = [
        [
            'name'    => 'CI - Pull Request Gate',
            'file'    => '.github/workflows/ci.yml',
            'trigger' => ['event' => 'pull_request', 'branches' => ['main']],
            'jobs'    => [
                ['id' => 'lint-and-test', 'name' => 'Lint & Test', 'steps' => [
                    'checkout',
                    'setup-php-8.3',
                    'composer-install',
                    'php-syntax-lint',
                    'copy-env',
                    'artisan-key-generate',
                    'migrate-sqlite',
                    'artisan-test',
                ]],
            ],
            'purpose' => 'Fail-fast gate on every PR to main: lint, migrate, test.',
        ],
        [
            'name'    => 'Deploy - Main Branch',
            'file'    => '.github/workflows/deploy.yml',
            'trigger' => ['event' => 'push', 'branches' => ['main']],
            'jobs'    => [
                ['id' => 'deploy', 'name' => 'Build, Push & Deploy', 'steps' => [
                    'checkout',
                    'gcp-auth',
                    'setup-gcloud',
                    'docker-configure',
                    'docker-build',
                    'docker-push',
                    'cloud-run-deploy',
                    'smoke-test-health',
                    'rollback-on-failure',
                ]],
            ],
            'purpose' => 'Build image, push to GCR, deploy to Cloud Run, smoke-test /health, auto-rollback.',
        ],
        [
            'name'    => 'Rollback - Manual Traffic Re-route',
            'file'    => '.github/workflows/rollback.yml',
            'trigger' => ['event' => 'workflow_dispatch', 'inputs' => ['previous_revision', 'region']],
            'jobs'    => [
                ['id' => 'rollback', 'name' => 'Re-route traffic to previous revision', 'steps' => [
                    'gcp-auth',
                    'setup-gcloud',
                    'verify-revision-exists',
                    'update-traffic-100pct',
                    'smoke-test-health',
                ]],
            ],
            'purpose' => 'Manual: route 100% Cloud Run traffic to a named prior revision.',
        ],
    ];

    /**
     * GET /api/v1/ci/pipelines
     */
    public function pipelines(): JsonResponse
    {
        $pipelines = array_map(function (array $wf): array {
            return array_merge($wf, [
                'last_run' => [
                    'status'       => 'stub',
                    'commit_sha'   => null,
                    'started_at'   => null,
                    'duration_sec' => null,
                    'note'         => 'Production: hydrate from GitHub Actions API using GH_TOKEN secret.',
                ],
            ]);
        }, self::WORKFLOWS);

        return response()->json([
            'total'     => count($pipelines),
            'pipelines' => $pipelines,
        ]);
    }

    /**
     * GET /ci
     *
     * Pipeline status dashboard Blade page.
     */
    public function view(): \Illuminate\View\View
    {
        return view('ci');
    }
}
