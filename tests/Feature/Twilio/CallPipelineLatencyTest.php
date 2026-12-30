<?php

namespace Tests\Feature\Twilio;

use App\Http\Middleware\ValidateTwilioRequest;
use App\Infrastructure\Persistence\Eloquent\Call\CallModel;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use App\Jobs\Integrations\SyncCallToHubSpotJob;
use App\Jobs\RecordCallUsageJob;
use App\Services\ConversationMemoryService;
use App\Services\Integrations\HubSpot\HubSpotOAuthService;
use App\Services\Integrations\HubSpot\HubSpotSyncService;
use App\Services\UsageTrackingService;
use Database\Factories\FlowModelFactory;
use Database\Factories\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CallPipelineLatencyTest extends TestCase
{
    use RefreshDatabase;

    private const NUMBER = '+14155552001';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateTwilioRequest::class);
    }

    public function test_usage_is_reported_outside_the_call(): void
    {
        Queue::fake();
        $this->mock(UsageTrackingService::class)->shouldNotReceive('incrementCallCount');
        $tenant = $this->tenantWithHubSpotStep('connected');

        $this->inbound()->assertOk();

        Queue::assertPushed(RecordCallUsageJob::class, fn (RecordCallUsageJob $job): bool => $job->tenantId === $tenant->id);
    }

    public function test_the_usage_job_charges_its_tenant_and_ignores_deleted_ones(): void
    {
        $tenant = TenantFactory::new()->create();
        $usage = $this->mock(UsageTrackingService::class);
        $usage->shouldReceive('incrementCallCount')->once()->withArgs(fn (TenantModel $charged): bool => $charged->is($tenant));

        (new RecordCallUsageJob($tenant->id))->handle($usage);
        (new RecordCallUsageJob('00000000-0000-0000-0000-000000000000'))->handle($usage);
    }

    public function test_the_hubspot_step_queues_a_contact_only_sync(): void
    {
        Queue::fake();
        $this->tenantWithHubSpotStep('connected');

        $this->inbound()->assertOk()->assertSee('We are saving the details of your call.');

        $callId = CallModel::sole()->id;
        Queue::assertPushed(SyncCallToHubSpotJob::class, fn (SyncCallToHubSpotJob $job): bool => $job->callId === $callId && $job->contactOnly);
    }

    public function test_the_hubspot_step_does_not_promise_anything_when_disconnected(): void
    {
        Queue::fake();
        $this->tenantWithHubSpotStep('disconnected');

        $this->inbound()->assertOk()->assertDontSee('We are saving');

        Queue::assertNotPushed(SyncCallToHubSpotJob::class);
    }

    /** @return array<string, array{bool, int}> */
    public static function hubSpotSyncs(): array
    {
        return ['mid-call' => [true, 0], 'end of call' => [false, 1]];
    }

    #[DataProvider('hubSpotSyncs')]
    public function test_the_call_note_is_only_written_by_the_final_sync(bool $contactOnly, int $notes): void
    {
        Queue::fake();
        $tenant = $this->tenantWithHubSpotStep('connected');
        $this->inbound()->assertOk();

        $hubspot = \Mockery::mock();
        $hubspot->shouldReceive('crm->contacts->searchApi->doSearch->getResults')
            ->andReturn([new class
            {
                public function getId(): string
                {
                    return '501';
                }
            }]);
        $hubspot->shouldReceive('crm->objects->notes->basicApi->create')->times($notes);
        $this->mock(HubSpotOAuthService::class)
            ->shouldReceive('clientFor')->andReturn($hubspot);

        $result = app(HubSpotSyncService::class)->syncCall($tenant, CallModel::sole(), $contactOnly);

        $this->assertTrue($result['ok']);
        $this->assertSame('501', $result['contact_id']);
    }

    public function test_memory_lookups_are_short(): void
    {
        $timeouts = [];
        Http::fake(function (Request $request, array $options) use (&$timeouts) {
            $timeouts[] = $options['timeout'];

            return Http::response(['profiles' => []]);
        });

        $memory = new ConversationMemoryService;
        $memory->searchProfile(self::NUMBER, 'store', 'AC1', 'token');
        $memory->recallProfile('profile', 'store', 'AC1', 'token');

        $this->assertSame([4, 4], $timeouts);
    }

    private function inbound(): TestResponse
    {
        return $this->post('/twilio/inbound', [
            'CallSid' => 'CA'.str_repeat('5', 32),
            'From' => '+14155550123',
            'To' => self::NUMBER,
        ]);
    }

    private function tenantWithHubSpotStep(string $status): TenantModel
    {
        $tenant = TenantFactory::new()->create(['settings' => ['integrations' => ['hubspot' => ['status' => $status]]]]);
        FlowModelFactory::new()->withPhone(self::NUMBER)->create([
            'tenant_id' => $tenant->id,
            'language' => 'en-US',
            'config' => ['start_step' => 'crm', 'steps' => [
                'crm' => ['id' => 'crm', 'type' => 'hubspot', 'config' => [], 'next' => 'end'],
                'end' => ['id' => 'end', 'type' => 'hangup'],
            ]],
        ]);

        return $tenant;
    }
}
