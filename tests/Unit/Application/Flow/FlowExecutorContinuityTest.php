<?php

namespace Tests\Unit\Application\Flow;

use App\Application\Flow\Services\FlowExecutor;
use App\Application\Flow\Services\TwilioPublicUrl;
use App\Domain\Call\Entities\Call;
use App\Domain\Call\ValueObjects\CallSid;
use App\Domain\Call\ValueObjects\PhoneNumber;
use App\Domain\Flow\Entities\Flow;
use App\Domain\Flow\ValueObjects\FlowConfig;
use App\Services\McpToolService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FlowExecutorContinuityTest extends TestCase
{
    public function test_continuing_steps_with_successor_emit_redirect(): void
    {
        config([
            'twilio.webhook_allowed_hosts' => ['example.com'],
            'twilio.conversation_memory_store_id' => null,
            'twilio.account_sid' => null,
            'twilio.auth_token' => null,
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://example.com/hook' => Http::response(['ok' => true], 200),
        ]);

        $mcp = $this->createMock(McpToolService::class);
        $mcp->method('callTool')->willReturn([
            'content' => [['type' => 'text', 'text' => 'ok']],
            'isError' => false,
            'text' => 'ok',
        ]);
        $this->app->instance(McpToolService::class, $mcp);

        $executor = $this->app->make(FlowExecutor::class);
        $call = $this->makeCall();

        foreach (['say', 'memory', 'analyze', 'webhook', 'mcp_tool'] as $type) {
            $flow = $this->makeFlow($type);
            $twiml = (string) $executor->executeStep('s1', $flow, $call);

            $this->assertStringContainsString(
                '<Redirect>'.TwilioPublicUrl::to('/twilio/step').'</Redirect>',
                $twiml,
                $type.' with next must redirect',
            );
        }
    }

    public function test_hangup_and_transfer_do_not_redirect(): void
    {
        $executor = $this->app->make(FlowExecutor::class);
        $call = $this->makeCall();

        $hangup = (string) $executor->executeStep('s1', $this->makeFlow('hangup', withNext: false), $call);
        $this->assertStringContainsString('<Hangup/>', $hangup);
        $this->assertStringNotContainsString('<Redirect>', $hangup);

        $transfer = (string) $executor->executeStep('s1', $this->makeFlow('transfer', withNext: false), $call);
        $this->assertStringContainsString('<Dial>', $transfer);
        $this->assertStringNotContainsString('<Redirect>', $transfer);
    }

    private function makeCall(): Call
    {
        return new Call(
            id: 'call-1',
            tenantId: 'tenant-1',
            flowId: 'flow-1',
            callSid: new CallSid('CA'.str_repeat('a', 32)),
            fromNumber: new PhoneNumber('+12345678901'),
            toNumber: new PhoneNumber('+19876543210'),
        );
    }

    private function makeFlow(string $type, bool $withNext = true): Flow
    {
        $config = match ($type) {
            'say' => ['text' => 'Hello'],
            'webhook' => ['url' => 'https://example.com/hook', 'method' => 'POST', 'body' => '{}'],
            'mcp_tool' => ['server' => 'sqlite', 'tool' => 'list_tables', 'parameters' => '{}', 'variable' => 'tables'],
            'transfer' => ['destination' => 'number', 'value' => '+15551234567'],
            default => [],
        };

        $steps = [
            's1' => [
                'id' => 's1',
                'type' => $type,
                'config' => $config,
                'next' => $withNext ? 'hangup' : null,
            ],
        ];

        if ($withNext) {
            $steps['hangup'] = ['id' => 'hangup', 'type' => 'hangup'];
        }

        return new Flow(
            id: 'flow-1',
            tenantId: 'tenant-1',
            name: 'Continuity Flow',
            description: null,
            phoneNumber: '+19876543210',
            config: FlowConfig::fromArray([
                'start_step' => 's1',
                'steps' => $steps,
            ]),
        );
    }
}
