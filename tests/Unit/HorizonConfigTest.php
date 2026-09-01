<?php

namespace Tests\Unit;

use App\Jobs\DispatchWebhookJob;
use App\Jobs\Integrations\SyncCallToHubSpotJob;
use Tests\TestCase;

class HorizonConfigTest extends TestCase
{
    public function test_default_supervisor_has_retries_and_bounded_lifetime(): void
    {
        $defaults = config('horizon.defaults.supervisor-1');

        $this->assertSame(['high', 'default', 'low'], $defaults['queue']);
        $this->assertGreaterThanOrEqual(2, $defaults['maxProcesses']);
        $this->assertGreaterThanOrEqual(3, $defaults['tries'], 'Transient Twilio/network failures must be retried');
        $this->assertGreaterThan(0, $defaults['maxTime']);
        $this->assertGreaterThan(0, $defaults['maxJobs']);
    }

    public function test_routine_jobs_are_silenced(): void
    {
        $silenced = config('horizon.silenced', []);

        $this->assertContains(SyncCallToHubSpotJob::class, $silenced);
        $this->assertContains(DispatchWebhookJob::class, $silenced);
    }

    public function test_fast_termination_enabled(): void
    {
        $this->assertTrue(config('horizon.fast_termination'));
    }
}
