<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * API contract regression tests — guard the public JSON shapes that
 * downstream consumers (Kong upstreams, dashboards, smoke tests) rely on.
 */
class ApiContractTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
    }

    public function test_auth_realms_contract(): void
    {
        $r = $this->getJson('/api/v1/auth/realms');
        $r->assertStatus(200);
        $r->assertJsonStructure(['realms', 'total', 'keycloak_version']);
    }

    public function test_modules_contract(): void
    {
        $r = $this->getJson('/api/v1/modules');
        $r->assertStatus(200);
        $r->assertJsonStructure([['slug', 'name', 'internal_url', 'api_version', 'health_status', 'is_active']]);
    }

    public function test_acl_strategies_contract(): void
    {
        $r = $this->getJson('/api/v1/acl/strategies');
        $r->assertStatus(200);
        $r->assertJsonStructure(['strategies', 'total']);
    }

    public function test_quality_tests_contract(): void
    {
        $r = $this->getJson('/api/v1/quality/tests');
        $r->assertStatus(200);
        $r->assertJsonStructure([
            'run_date', 'overall_pass', 'totals' => ['total', 'passed', 'failed'], 'suites', 'ci_gate',
        ]);
    }

    public function test_quality_load_test_contract(): void
    {
        $r = $this->getJson('/api/v1/quality/load-test');
        $r->assertStatus(200);
        $r->assertJsonStructure(['run_date', 'overall_pass', 'scenarios']);
    }

    public function test_quality_pentest_contract(): void
    {
        $r = $this->getJson('/api/v1/quality/pentest');
        $r->assertStatus(200);
        $r->assertJsonStructure(['report_date', 'summary' => ['total_findings'], 'findings']);
    }
}
