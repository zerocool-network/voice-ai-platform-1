<?php

namespace Tests\Unit\Application\Flow;

use App\Application\Flow\Services\FlowExecutor;
use App\Domain\Call\Entities\Call;
use App\Domain\Call\ValueObjects\CallSid;
use App\Domain\Call\ValueObjects\PhoneNumber;
use App\Domain\Flow\Entities\Flow;
use App\Domain\Flow\Services\AiServiceInterface;
use App\Domain\Flow\ValueObjects\FlowConfig;
use App\Domain\Knowledge\Services\KnowledgeRetrievalService;
use App\Jobs\Integrations\SyncCallToHubSpotJob;
use App\Services\ConversationMemoryService;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Twilio\TwiML\VoiceResponse;

class HubSpotAsyncStepTest extends TestCase
{
    public function test_hubspot_step_dispatches_async_job_and_speaks_success(): void
    {
        Queue::fake();
        $config = FlowConfig::fromArray([
            'start_step' => 'hs',
            'steps' => [
                'hs' => ['id' => 'hs', 'type' => 'hubspot', 'config' => []],
                'hangup' => ['id' => 'hangup', 'type' => 'hangup'],
            ],
        ]);
        $flow = new Flow('flow-hs', 'tenant-hs', 'HS', null, null, $config, true, 1, 'en-US');
        $call = new Call(
            id: (string) Str::uuid(),
            tenantId: 'tenant-hs',
            flowId: 'flow-hs',
            callSid: new CallSid('CA'.str_repeat('a', 32)),
            fromNumber: new PhoneNumber('+15551234567'),
            toNumber: new PhoneNumber('+14159309192'),
            status: 'in_progress',
            context: [],
        );

        $executor = new FlowExecutor(
            aiService: $this->createMock(AiServiceInterface::class),
            knowledgeRetrieval: $this->createMock(KnowledgeRetrievalService::class),
            memoryService: $this->createMock(ConversationMemoryService::class),
        );

        $response = $executor->executeStep('hs', $flow, $call);

        $this->assertInstanceOf(VoiceResponse::class, $response);
        $this->assertStringNotContainsString('not configured', (string) $response);
        Queue::assertPushed(SyncCallToHubSpotJob::class, fn (SyncCallToHubSpotJob $job) => $job->tenantId === 'tenant-hs' && $job->callId === $call->id());
    }
}
