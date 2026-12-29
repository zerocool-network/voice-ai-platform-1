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
use App\Services\ConversationMemoryService;
use Tests\TestCase;

class FlowExecutorMemoryStepTest extends TestCase
{
    public function test_memory_step_with_successor_redirects_after_lookup(): void
    {
        $aiService = new class implements AiServiceInterface
        {
            public function chat(array $messages, float $temperature = 0.7, int $maxTokens = 512): string
            {
                return 'This is a mock AI response.';
            }
        };

        $memoryService = $this->createMock(ConversationMemoryService::class);
        $memoryService->method('isConfigured')->willReturn(true);
        $memoryService->method('searchProfile')->willReturn(null);

        $executor = new FlowExecutor(
            $aiService,
            $this->createMock(KnowledgeRetrievalService::class),
            $memoryService,
        );

        $config = FlowConfig::fromArray([
            'start_step' => 's1',
            'steps' => [
                's1' => ['id' => 's1', 'type' => 'memory', 'config' => [], 'next' => 'hangup'],
                'hangup' => ['id' => 'hangup', 'type' => 'hangup'],
            ],
        ]);

        $flow = new Flow(
            id: 'flow-1',
            tenantId: 'tenant-1',
            name: 'Test Flow',
            description: null,
            phoneNumber: '+19876543210',
            config: $config,
        );

        $call = new Call(
            id: 'call-1',
            tenantId: 'tenant-1',
            flowId: 'flow-1',
            callSid: new CallSid('CA'.str_repeat('a', 32)),
            fromNumber: new PhoneNumber('+12345678901'),
            toNumber: new PhoneNumber('+19876543210'),
        );

        $twiml = (string) $executor->executeStep('s1', $flow, $call);

        $this->assertStringContainsString('<Redirect>', $twiml);
        $this->assertStringContainsString('/twilio/step', $twiml);
    }

    public function test_memory_step_unconfigured_speaks_localized_error_and_redirects(): void
    {
        config([
            'twilio.conversation_memory_store_id' => null,
            'twilio.account_sid' => null,
            'twilio.auth_token' => null,
        ]);

        $aiService = new class implements AiServiceInterface
        {
            public function chat(array $messages, float $temperature = 0.7, int $maxTokens = 512): string
            {
                return 'This is a mock AI response.';
            }
        };

        $executor = new FlowExecutor(
            $aiService,
            $this->createMock(KnowledgeRetrievalService::class),
            new ConversationMemoryService,
        );

        $config = FlowConfig::fromArray([
            'start_step' => 's1',
            'steps' => [
                's1' => ['id' => 's1', 'type' => 'memory', 'config' => [], 'next' => 'hangup'],
                'hangup' => ['id' => 'hangup', 'type' => 'hangup'],
            ],
        ]);

        $flow = new Flow(
            id: 'flow-1',
            tenantId: 'tenant-1',
            name: 'Test Flow',
            description: null,
            phoneNumber: '+19876543210',
            config: $config,
        );

        $call = new Call(
            id: 'call-1',
            tenantId: 'tenant-1',
            flowId: 'flow-1',
            callSid: new CallSid('CA'.str_repeat('a', 32)),
            fromNumber: new PhoneNumber('+12345678901'),
            toNumber: new PhoneNumber('+19876543210'),
        );

        $twiml = (string) $executor->executeStep('s1', $flow, $call);

        $this->assertStringContainsString('Unable to load your profile.', $twiml);
        $this->assertStringContainsString('<Redirect>', $twiml);
        $this->assertStringContainsString('/twilio/step', $twiml);
    }

    public function test_memory_step_stores_traits_when_profile_exists_and_redirects(): void
    {
        config([
            'twilio.conversation_memory_store_id' => 'mem_store_test',
            'twilio.account_sid' => 'ACtest',
            'twilio.auth_token' => 'token',
        ]);

        $aiService = new class implements AiServiceInterface
        {
            public function chat(array $messages, float $temperature = 0.7, int $maxTokens = 512): string
            {
                return 'This is a mock AI response.';
            }
        };

        $memoryService = $this->createMock(ConversationMemoryService::class);
        $memoryService->method('isConfigured')->willReturn(true);
        $memoryService->method('searchProfile')->willReturn([
            'id' => 'mem_profile_test',
            'traits' => ['name' => 'Ada'],
        ]);
        $memoryService->method('recallProfile')->willReturn([
            'observations' => [['text' => 'Prefers email']],
        ]);

        $executor = new FlowExecutor(
            $aiService,
            $this->createMock(KnowledgeRetrievalService::class),
            $memoryService,
        );

        $config = FlowConfig::fromArray([
            'start_step' => 's1',
            'steps' => [
                's1' => ['id' => 's1', 'type' => 'memory', 'config' => [], 'next' => 'hangup'],
                'hangup' => ['id' => 'hangup', 'type' => 'hangup'],
            ],
        ]);

        $flow = new Flow(
            id: 'flow-1',
            tenantId: 'tenant-1',
            name: 'Test Flow',
            description: null,
            phoneNumber: '+19876543210',
            config: $config,
        );

        $call = new Call(
            id: 'call-1',
            tenantId: 'tenant-1',
            flowId: 'flow-1',
            callSid: new CallSid('CA'.str_repeat('a', 32)),
            fromNumber: new PhoneNumber('+12345678901'),
            toNumber: new PhoneNumber('+19876543210'),
        );

        $twiml = (string) $executor->executeStep('s1', $flow, $call);

        $this->assertSame('Ada', $call->context()['customer_name']);
        $this->assertSame('Prefers email', $call->context()['customer_context']);
        $this->assertStringContainsString('<Redirect>', $twiml);
    }
}
