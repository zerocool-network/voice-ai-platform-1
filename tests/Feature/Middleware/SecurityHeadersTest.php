<?php

namespace Tests\Feature\Middleware;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_present_on_web_responses(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'geolocation=(self), microphone=(self)');
    }

    public function test_security_headers_are_present_on_api_responses(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertOk();
        $response->assertHeader('Strict-Transport-Security');
        $response->assertHeader('X-Content-Type-Options');
    }

    public function test_csp_allows_the_running_vite_dev_server_in_local(): void
    {
        $this->app['env'] = 'local';
        $this->runViteFrom('https://voice-ai-platform.test:5173');

        $csp = (string) $this->get('/login')->assertOk()->headers->get('Content-Security-Policy');

        foreach (['script-src', 'style-src', 'font-src'] as $directive) {
            $this->assertMatchesRegularExpression(
                "~{$directive} [^;]*https://voice-ai-platform\.test:5173~",
                $csp,
            );
        }
    }

    public function test_csp_ignores_a_leftover_hot_file_outside_local(): void
    {
        $this->app['env'] = 'production';
        $this->runViteFrom('https://voice-ai-platform.test:5173');

        $csp = (string) $this->get('/login')->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("script-src 'self' 'unsafe-inline' 'unsafe-eval';", $csp);
        $this->assertStringNotContainsString(':5173', $csp);
    }

    public function test_csp_ignores_a_malformed_hot_file(): void
    {
        $this->app['env'] = 'local';
        $this->runViteFrom('https://vite.test:5173; script-src *');

        $csp = (string) $this->get('/login')->headers->get('Content-Security-Policy');

        $this->assertStringNotContainsString('vite.test', $csp);
    }

    private function runViteFrom(string $url): void
    {
        $hotFile = tempnam(sys_get_temp_dir(), 'vite-hot');
        file_put_contents($hotFile, $url);
        $this->beforeApplicationDestroyed(fn () => @unlink($hotFile));

        Vite::useHotFile($hotFile);
    }
}
