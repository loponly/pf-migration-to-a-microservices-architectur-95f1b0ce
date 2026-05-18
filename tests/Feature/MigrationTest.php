<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
    }

    public function test_password_verify_happy_path_bcrypt_user(): void
    {
        $response = $this->postJson('/api/v1/migration/password-verify', [
            'email'    => 'alice@6ammart.com',
            'password' => 'Password1!',
        ]);
        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $this->assertNotEmpty($response->json('access_token'));
    }

    public function test_password_verify_rejects_invalid_credentials(): void
    {
        $response = $this->postJson('/api/v1/migration/password-verify', [
            'email'    => 'alice@6ammart.com',
            'password' => 'wrong-password',
        ]);
        $response->assertStatus(401);
        $response->assertJson(['success' => false, 'error' => 'invalid_credentials']);
    }

    public function test_password_verify_returns_404_for_unknown_user(): void
    {
        $response = $this->postJson('/api/v1/migration/password-verify', [
            'email'    => 'nobody@6ammart.com',
            'password' => 'whatever',
        ]);
        $response->assertStatus(404);
        $response->assertJson(['success' => false, 'error' => 'user_not_found']);
    }
}
