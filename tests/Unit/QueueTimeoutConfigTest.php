<?php

namespace Tests\Unit;

use Illuminate\Contracts\Queue\ShouldQueue;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

class QueueTimeoutConfigTest extends TestCase
{
    public function test_no_job_can_be_picked_up_twice_or_killed_early(): void
    {
        $workerTimeout = config('horizon.defaults.supervisor-1.timeout');
        $jobTimeouts = [];

        foreach (Finder::create()->files()->in(app_path('Jobs'))->name('*.php') as $file) {
            $class = 'App\\Jobs\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());
            $this->assertTrue(is_subclass_of($class, ShouldQueue::class), $class);
            $jobTimeouts[$class] = get_class_vars($class)['timeout'] ?? 0;
        }

        $this->assertGreaterThan(max($jobTimeouts), $workerTimeout);
        $this->assertGreaterThan($workerTimeout, config('queue.connections.redis.retry_after'));
        $this->assertGreaterThan($workerTimeout, config('queue.connections.database.retry_after'));
    }

    public function test_jobs_are_not_retried_unless_they_ask_for_it(): void
    {
        // Retrying SendSmsCampaign would text the same people again.
        $this->assertSame(1, config('horizon.defaults.supervisor-1.tries'));
    }
}
