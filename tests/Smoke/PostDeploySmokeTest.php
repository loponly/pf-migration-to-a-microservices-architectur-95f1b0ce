<?php

namespace Tests\Smoke;

use PHPUnit\Framework\TestCase;

/**
 * Post-deploy smoke tests — runnable against ANY deployed environment.
 *
 * Usage:
 *   BASE_URL=https://staging.6ammart.com vendor/bin/phpunit --testsuite=Smoke
 *
 * Falls back to http://localhost:8080 when BASE_URL is unset.
 */
class PostDeploySmokeTest extends TestCase
{
    private string $baseUrl;

    protected function setUp(): void
    {
        $this->baseUrl = rtrim(getenv('BASE_URL') ?: 'http://localhost:8080', '/');
    }

    public function test_health_endpoint_is_reachable(): void
    {
        [$status, $body] = $this->httpGet('/health');
        $this->assertSame(200, $status, "GET {$this->baseUrl}/health expected 200, got {$status}");
        $this->assertStringContainsString('"status":"ok"', $body);
    }

    public function test_ready_endpoint_returns_ready_true(): void
    {
        [$status, $body] = $this->httpGet('/ready');
        $this->assertSame(200, $status);
        $this->assertStringContainsString('"ready":true', $body);
    }

    public function test_live_endpoint_returns_alive_true(): void
    {
        [$status, $body] = $this->httpGet('/live');
        $this->assertSame(200, $status);
        $this->assertStringContainsString('"alive":true', $body);
    }

    public function test_modules_endpoint_returns_json_array(): void
    {
        [$status, $body] = $this->httpGet('/api/v1/modules');
        $this->assertSame(200, $status);
        $decoded = json_decode($body, true);
        $this->assertIsArray($decoded, 'GET /api/v1/modules must return a JSON array');
    }

    public function test_quality_tests_endpoint_returns_summary(): void
    {
        [$status, $body] = $this->httpGet('/api/v1/quality/tests');
        $this->assertSame(200, $status);
        $decoded = json_decode($body, true);
        $this->assertIsArray($decoded);
        $this->assertArrayHasKey('suites', $decoded);
        $this->assertArrayHasKey('overall_pass', $decoded);
    }

    /**
     * @return array{0:int,1:string}
     */
    private function httpGet(string $path): array
    {
        $ch = curl_init($this->baseUrl . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);
        $body   = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return [$status, (string) $body];
    }
}
