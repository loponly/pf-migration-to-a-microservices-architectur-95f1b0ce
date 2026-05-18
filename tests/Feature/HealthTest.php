<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_endpoint_returns_ok(): void
    {
        $response = $this->get('/health');
        $response->assertStatus(200);
        $response->assertJson(['status' => 'ok', 'service' => 'central-core']);
    }

    public function test_ready_endpoint_returns_ready_true(): void
    {
        $response = $this->get('/ready');
        $response->assertStatus(200);
        $response->assertJson(['ready' => true]);
    }

    public function test_live_endpoint_returns_alive_true(): void
    {
        $response = $this->get('/live');
        $response->assertStatus(200);
        $response->assertJson(['alive' => true]);
    }
}
