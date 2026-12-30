<?php

namespace Tests\Unit\Application\Flow;

use App\Application\Flow\Services\WebhookDestinationGuard;
use Tests\TestCase;

class WebhookDestinationGuardTest extends TestCase
{
    public function test_allows_https_url_when_host_is_on_the_allowlist(): void
    {
        config(['twilio.webhook_allowed_hosts' => ['example.com']]);

        $guard = new WebhookDestinationGuard;

        $this->assertTrue($guard->allows('https://example.com/hook'));
    }

    public function test_denies_http_url_even_when_host_is_on_the_allowlist(): void
    {
        config(['twilio.webhook_allowed_hosts' => ['example.com']]);

        $guard = new WebhookDestinationGuard;

        $this->assertFalse($guard->allows('http://example.com/hook'));
    }

    public function test_denies_loopback_https_destination(): void
    {
        config(['twilio.webhook_allowed_hosts' => ['127.0.0.1', 'example.com']]);

        $guard = new WebhookDestinationGuard;

        $this->assertFalse($guard->allows('https://127.0.0.1/hook'));
    }

    public function test_denies_private_https_destination(): void
    {
        config(['twilio.webhook_allowed_hosts' => ['10.0.0.1', 'example.com']]);

        $guard = new WebhookDestinationGuard;

        $this->assertFalse($guard->allows('https://10.0.0.1/hook'));
    }

    public function test_denies_link_local_metadata_https_destination(): void
    {
        config(['twilio.webhook_allowed_hosts' => ['169.254.169.254', 'example.com']]);

        $guard = new WebhookDestinationGuard;

        $this->assertFalse($guard->allows('https://169.254.169.254/'));
    }

    public function test_empty_allowlist_denies_otherwise_valid_https_url(): void
    {
        config(['twilio.webhook_allowed_hosts' => []]);

        $guard = new WebhookDestinationGuard;

        $this->assertFalse($guard->allows('https://example.com/hook'));
    }
}
