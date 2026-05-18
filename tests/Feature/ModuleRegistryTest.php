<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleRegistryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
    }

    public function test_modules_endpoint_returns_seven_seeded_modules(): void
    {
        $response = $this->getJson('/api/v1/modules');
        $response->assertStatus(200);
        $this->assertCount(7, $response->json());
    }

    public function test_module_routing_endpoint_returns_internal_url(): void
    {
        $response = $this->getJson('/api/v1/modules/ai/routing');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'slug', 'name', 'internal_url', 'api_version',
            'capabilities', 'health_status', 'is_active', 'consumed_by',
        ]);
        $this->assertSame('ai', $response->json('slug'));
    }

    public function test_heartbeat_updates_health_status(): void
    {
        $response = $this->postJson('/api/v1/modules/rental/heartbeat', [
            'status' => 'degraded',
        ]);
        $response->assertStatus(200);
        $this->assertSame('degraded', $response->json('health_status'));
        $this->assertNotEmpty($response->json('last_health_check_at'));
    }
}
