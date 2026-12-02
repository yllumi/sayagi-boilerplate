<?php

declare(strict_types=1);

namespace Tests\Feature;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use PHPUnit\Framework\TestCase;

/**
 * Integration checks against a running Webman instance.
 *
 * CI starts the server before running PHPUnit. Locally, run `composer dev`
 * (or `php start.php start`) and optionally set TEST_ADMIN_USERNAME,
 * TEST_ADMIN_PASSWORD and TEST_BASE_URL.
 */
final class HttpSmokeTest extends TestCase
{
    private Client $client;

    private string $baseUrl;

    protected function setUp(): void
    {
        $this->baseUrl = rtrim((string) (getenv('TEST_BASE_URL') ?: 'http://127.0.0.1:8989'), '/');
        $this->client = new Client([
            'base_uri' => $this->baseUrl,
            'http_errors' => false,
            'timeout' => 5,
        ]);

        try {
            $this->client->get('/api/health');
        } catch (GuzzleException $e) {
            self::markTestSkipped('Webman tidak berjalan di ' . $this->baseUrl . ': ' . $e->getMessage());
        }
    }

    public function testHealthEndpointIsPublic(): void
    {
        $response = $this->client->get('/api/health');

        self::assertSame(200, $response->getStatusCode());

        $payload = json_decode((string) $response->getBody(), true);

        self::assertTrue($payload['success']);
        self::assertSame('ok', $payload['data']['status']);
        self::assertNotEmpty($response->getHeaderLine('X-Request-Id'));
    }

    public function testLivenessAndReadinessProbes(): void
    {
        $live = $this->client->get('/health');

        self::assertSame(200, $live->getStatusCode());
        self::assertSame('ok', json_decode((string) $live->getBody(), true)['data']['status']);

        $ready = $this->client->get('/health/ready');
        $payload = json_decode((string) $ready->getBody(), true);

        self::assertContains($ready->getStatusCode(), [200, 503]);
        self::assertArrayHasKey('checks', $payload['data']);
        self::assertArrayHasKey('database', $payload['data']['checks']);
        self::assertArrayHasKey('queue', $payload['data']['checks']);
        self::assertNotSame('', $ready->getHeaderLine('X-Request-Id'));
    }

    public function testStatusPageRendersDependencyHealth(): void
    {
        $response = $this->client->get('/status');

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('text/html', (string) $response->getHeaderLine('Content-Type'));

        $html = (string) $response->getBody();

        self::assertStringContainsString('Status layanan', $html);
        self::assertStringContainsString('Database', $html);
    }

    public function testFeatureFlagsEndpointIsPublic(): void
    {
        $response = $this->client->get('/api/features');

        self::assertSame(200, $response->getStatusCode());

        $payload = json_decode((string) $response->getBody(), true);

        self::assertTrue($payload['success']);
        self::assertArrayHasKey('audit_log', $payload['data']);
    }

    public function testProtectedEndpointRejectsMissingToken(): void
    {
        $response = $this->client->get('/api/auth/me');

        self::assertSame(401, $response->getStatusCode());

        $payload = json_decode((string) $response->getBody(), true);

        self::assertFalse($payload['success']);
        self::assertSame('SBZ-AUTH-004', $payload['code']);
        self::assertNotEmpty($payload['trace_id']);
        self::assertSame($payload['trace_id'], $response->getHeaderLine('X-Request-Id'));
    }

    public function testUnknownApiEndpointReturnsCodedError(): void
    {
        $response = $this->client->get('/api/tidak-ada');

        self::assertSame(404, $response->getStatusCode());

        $payload = json_decode((string) $response->getBody(), true);

        self::assertFalse($payload['success']);
        self::assertSame('SBZ-API-001', $payload['code']);
        self::assertArrayHasKey('trace_id', $payload);
    }

    public function testCmsOpenApiIsPublic(): void
    {
        $response = $this->client->get('/api/v1/openapi.json');

        self::assertSame(200, $response->getStatusCode());

        $payload = json_decode((string) $response->getBody(), true);

        self::assertSame('3.0.3', $payload['openapi']);
        self::assertArrayHasKey('paths', $payload);
    }

    public function testLoginValidationReturnsFieldErrorsAndCode(): void
    {
        $response = $this->client->post('/api/auth/login', ['json' => ['username' => '']]);

        self::assertSame(422, $response->getStatusCode());

        $payload = json_decode((string) $response->getBody(), true);

        self::assertFalse($payload['success']);
        self::assertSame('SBZ-VALIDATION-001', $payload['code']);
        self::assertArrayHasKey('password', $payload['errors']);
    }

    public function testLoginAndMeFlow(): void
    {
        $username = (string) getenv('TEST_ADMIN_USERNAME');
        $password = (string) getenv('TEST_ADMIN_PASSWORD');

        if ($username === '' || $password === '') {
            self::markTestSkipped('TEST_ADMIN_USERNAME / TEST_ADMIN_PASSWORD belum diset.');
        }

        $login = $this->client->post('/api/auth/login', [
            'json' => ['username' => $username, 'password' => $password],
        ]);

        self::assertSame(200, $login->getStatusCode());

        $payload = json_decode((string) $login->getBody(), true);
        $token = $payload['data']['token'] ?? '';
        $user = $payload['data']['user'] ?? [];

        self::assertNotSame('', $token);
        self::assertArrayNotHasKey('password', $user);
        self::assertSame($username, $user['username']);

        $me = $this->client->get('/api/auth/me', [
            'headers' => ['Authorization' => 'Bearer ' . $token],
        ]);

        self::assertSame(200, $me->getStatusCode());

        $profile = json_decode((string) $me->getBody(), true);

        self::assertTrue($profile['success']);
        self::assertSame($user['id'], $profile['data']['user']['id']);
    }

    /**
     * Sayagi pages are the web surface for end users.
     */
    public function testUserDashboardPageRenders(): void
    {
        $response = $this->client->get('/dashboard');

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('text/html', (string) $response->getHeaderLine('Content-Type'));

        $html = (string) $response->getBody();

        self::assertStringContainsString('Dashboard pengguna', $html);
        self::assertStringContainsString('/panel', $html);
        self::assertStringContainsString('/spa/', $html);
    }

    public function testUnknownPageReturns404(): void
    {
        $response = $this->client->get('/halaman-tidak-ada');

        self::assertSame(404, $response->getStatusCode());
    }

    /**
     * Svelte is served as an installable PWA from /spa/.
     */
    public function testSpaShellAndPwaAssets(): void
    {
        $shell = $this->client->get('/spa/');

        if ($shell->getStatusCode() === 503) {
            self::markTestSkipped('SPA belum dibuild. Jalankan `composer build`.');
        }

        self::assertSame(200, $shell->getStatusCode());

        $html = (string) $shell->getBody();

        self::assertStringContainsString('manifest.json', $html);

        $manifest = $this->client->get('/spa/manifest.json');

        self::assertSame(200, $manifest->getStatusCode());
        self::assertStringContainsString('application/json', (string) $manifest->getHeaderLine('Content-Type'));

        $data = json_decode((string) $manifest->getBody(), true);

        self::assertSame('Sayagi Svelte', $data['name']);
        self::assertNotEmpty($data['icons']);

        foreach ($data['icons'] as $icon) {
            $response = $this->client->get('/spa/' . ltrim((string) $icon['src'], '/'));

            self::assertSame(200, $response->getStatusCode(), 'Icon hilang: ' . $icon['src']);
            self::assertStringContainsString('image/png', (string) $response->getHeaderLine('Content-Type'));
        }

        $worker = $this->client->get('/spa/sw.js');

        self::assertSame(200, $worker->getStatusCode());
        self::assertStringContainsString('javascript', (string) $worker->getHeaderLine('Content-Type'));
    }
}
