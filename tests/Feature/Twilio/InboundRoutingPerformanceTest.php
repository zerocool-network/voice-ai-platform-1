<?php

namespace Tests\Feature\Twilio;

use App\Domain\Flow\Services\AiServiceInterface;
use App\Http\Middleware\ValidateTwilioRequest;
use App\Jobs\RecordCallUsageJob;
use Database\Factories\FlowModelFactory;
use Database\Factories\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class InboundRoutingPerformanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance(AiServiceInterface::class, new class implements AiServiceInterface
        {
            public function chat(array $messages, float $temperature = 0.7, int $maxTokens = 512): string
            {
                return 'Mock AI response.';
            }
        });
        $this->withoutMiddleware(ValidateTwilioRequest::class);
    }

    public function test_inbound_resolves_flow_and_tenant_in_exactly_two_queries(): void
    {
        $tenant = TenantFactory::new()->create();
        FlowModelFactory::new()->withPhone('+14159309192')->create(['tenant_id' => $tenant->id]);

        DB::enableQueryLog();
        $response = $this->post('/twilio/inbound', [
            'CallSid' => 'CA'.str_repeat('a', 32),
            'From' => '+15551234567',
            'To' => '+14159309192',
        ]);
        $queries = collect(DB::getQueryLog());

        $response->assertOk();
        $response->assertSee('<Say', false);

        $flowSelects = $queries->filter(fn ($q) => Str::contains($q['query'], 'flows') && Str::startsWith(ltrim($q['query']), 'select'))->count();
        $tenantSelects = $queries->filter(fn ($q) => Str::contains($q['query'], 'tenants') && Str::startsWith(ltrim($q['query']), 'select'))->count();

        $this->assertSame(1, $flowSelects, 'Flow must be resolved with exactly one SELECT');
        $this->assertSame(2, $tenantSelects, 'Tenant resolved in routing + usage job (sync in tests, async in prod)');
        $jsonLookups = $queries->filter(fn ($q) => Str::contains($q['query'], 'settings->'))->count();
        $this->assertSame(0, $jsonLookups, 'No JSON settings->twilio_phone_number lookup allowed in inbound path');
    }

    public function test_inbound_with_flow_id_param_uses_single_flow_lookup(): void
    {
        $tenant = TenantFactory::new()->create();
        $flow = FlowModelFactory::new()->withPhone('+14159309192')->create(['tenant_id' => $tenant->id]);

        DB::enableQueryLog();
        $this->post('/twilio/inbound', [
            'CallSid' => 'CA'.str_repeat('b', 32),
            'From' => '+15551234567',
            'To' => '+14159309192',
            'flow_id' => $flow->id,
        ]);
        $queries = collect(DB::getQueryLog());

        $flowSelects = $queries->filter(fn ($q) => Str::contains($q['query'], 'flows') && Str::startsWith(ltrim($q['query']), 'select'))->count();
        $this->assertSame(1, $flowSelects);
    }

    public function test_inbound_dispatches_usage_job_asynchronously(): void
    {
        $tenant = TenantFactory::new()->create();
        FlowModelFactory::new()->withPhone('+14159309192')->create(['tenant_id' => $tenant->id]);

        Queue::fake();

        $this->post('/twilio/inbound', [
            'CallSid' => 'CA'.str_repeat('c', 32),
            'From' => '+15551234567',
            'To' => '+14159309192',
        ])->assertOk();

        Queue::assertPushed(RecordCallUsageJob::class, fn (RecordCallUsageJob $job) => $job->tenantId === $tenant->id);
    }
}
