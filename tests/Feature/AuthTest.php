<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_token_mint_happy_path_returns_jwt(): void
    {
        $response = $this->postJson('/api/v1/auth/token', [
            'realm' => 'customer',
            'sub'   => 'test-user-1',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['access_token', 'token_type', 'expires_in', 'realm']);
        $this->assertSame('customer', $response->json('realm'));
        $this->assertNotEmpty($response->json('access_token'));
    }

    public function test_introspect_validates_minted_token(): void
    {
        $mint = $this->postJson('/api/v1/auth/token', [
            'realm' => 'admin',
            'sub'   => 'test-admin',
        ]);
        $mint->assertStatus(200);
        $token = $mint->json('access_token');

        $introspect = $this->postJson('/api/v1/auth/introspect', ['token' => $token]);
        $introspect->assertStatus(200);
        $introspect->assertJson([
            'active' => true,
            'realm'  => 'admin',
            'sub'    => 'test-admin',
        ]);
    }

    public function test_invalid_realm_returns_400(): void
    {
        $response = $this->postJson('/api/v1/auth/token', [
            'realm' => 'totally-fake-realm',
        ]);

        $response->assertStatus(400);
        $response->assertJson(['error' => 'invalid_realm']);
    }
}
