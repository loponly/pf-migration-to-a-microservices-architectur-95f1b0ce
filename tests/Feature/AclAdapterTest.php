<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AclAdapterTest extends TestCase
{
    use RefreshDatabase;

    public function test_exchange_returns_oidc_token(): void
    {
        $response = $this->postJson('/api/v1/acl/exchange', [
            'legacy_token' => 'legacy-token-1234',
            'legacy_type'  => 'passport',
        ]);
        $response->assertStatus(200);
        $response->assertJsonStructure(['access_token', 'sub', 'realm', 'legacy_type']);
        $this->assertSame('passport', $response->json('legacy_type'));
    }

    public function test_exchange_rejects_short_legacy_token(): void
    {
        $response = $this->postJson('/api/v1/acl/exchange', [
            'legacy_token' => 'short',
            'legacy_type'  => 'sanctum',
        ]);
        $response->assertStatus(401);
        $response->assertJson(['error' => 'invalid_legacy_token']);
    }

    public function test_strategies_endpoint_lists_four_strategies(): void
    {
        $response = $this->getJson('/api/v1/acl/strategies');
        $response->assertStatus(200);
        $this->assertSame(4, $response->json('total'));
        $names = collect($response->json('strategies'))->pluck('legacy_type')->all();
        $this->assertEqualsCanonicalizing(
            ['passport', 'sanctum', 'session', 'auth_token'],
            $names
        );
    }

    public function test_exchange_supports_all_four_strategies(): void
    {
        foreach (['passport', 'sanctum', 'session', 'auth_token'] as $type) {
            $r = $this->postJson('/api/v1/acl/exchange', [
                'legacy_token' => 'legacy-token-1234',
                'legacy_type'  => $type,
            ]);
            $r->assertStatus(200);
            $this->assertSame($type, $r->json('legacy_type'));
        }
    }
}
