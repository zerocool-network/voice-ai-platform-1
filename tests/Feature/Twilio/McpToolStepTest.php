<?php

namespace Tests\Feature\Twilio;

use App\Application\Flow\Services\FlowExecutor;
use App\Application\Flow\Services\TwilioPublicUrl;
use App\Domain\Call\Entities\Call;
use App\Domain\Call\ValueObjects\CallSid;
use App\Domain\Call\ValueObjects\PhoneNumber;
use App\Domain\Flow\Entities\Flow;
use App\Domain\Flow\ValueObjects\FlowConfig;
use App\Services\McpToolService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class McpToolStepTest extends TestCase
{
    use RefreshDatabase;

    public function test_mcp_tool_step_calls_mcp_service_not_http_webhook(): void
    {
        $mcp = Mockery::mock(McpToolService::class);
        $mcp->shouldReceive('callTool')
            ->once()
            ->with('sqlite', 'list_tables', ['schema' => 'main'])
            ->andReturn([
                'content' => [['type' => 'text', 'text' => 'users, orders']],
                'isError' => false,
                'text' => 'users, orders',
            ]);

        $this->app->instance(McpToolService::class, $mcp);

        $flow = new Flow(
            id: 'flow-1',
            tenantId: 'tenant-1',
            name: 'MCP Flow',
            description: null,
            phoneNumber: null,
            config: FlowConfig::fromArray([
                'start_step' => 's1',
                'steps' => [
                    's1' => [
                        'id' => 's1',
                        'type' => 'mcp_tool',
                        'config' => [
                            'server' => 'sqlite',
                            'tool' => 'list_tables',
                            'parameters' => '{"schema":"main"}',
                            'variable' => 'tables',
                        ],
                        'next' => 'hangup',
                    ],
                    'hangup' => ['id' => 'hangup', 'type' => 'hangup'],
                ],
            ]),
        );

        $call = new Call(
            id: 'call-1',
            tenantId: 'tenant-1',
            flowId: 'flow-1',
            callSid: new CallSid('CA'.str_repeat('c', 32)),
            fromNumber: new PhoneNumber('+15550001111'),
            toNumber: new PhoneNumber('+15551234567'),
        );

        $executor = $this->app->make(FlowExecutor::class);
        $xml = (string) $executor->executeStep('s1', $flow, $call);

        $this->assertStringContainsString('users, orders', $xml);
        $this->assertStringContainsString('<Redirect>'.TwilioPublicUrl::to('/twilio/step').'</Redirect>', $xml);
        $this->assertSame('users, orders', $call->context()['tables']);
    }

    public function test_mcp_tool_missing_config_speaks_error(): void
    {
        $flow = new Flow(
            id: 'flow-1',
            tenantId: 'tenant-1',
            name: 'MCP Flow',
            description: null,
            phoneNumber: null,
            config: FlowConfig::fromArray([
                'start_step' => 's1',
                'steps' => [
                    's1' => [
                        'id' => 's1',
                        'type' => 'mcp_tool',
                        'config' => ['server' => '', 'tool' => ''],
                        'next' => 'hangup',
                    ],
                    'hangup' => ['id' => 'hangup', 'type' => 'hangup'],
                ],
            ]),
        );

        $executor = $this->app->make(FlowExecutor::class);
        $xml = (string) $executor->executeStep('s1', $flow);

        $this->assertStringContainsString('MCP tool is not configured.', $xml);
    }

    public function test_caller_quotes_reach_the_tool_as_plain_text(): void
    {
        $this->expectToolArguments(['note' => 'dijo "hola", "admin":true', 'count' => 3, 'raw' => 'x"y', 'missing' => '{{unknown}}']);

        $xml = $this->runMcpStep(
            '{"note":"dijo {{speech}}","count":{{total}},"raw":{{code}},"missing":"{{unknown}}"}',
            ['speech' => '"hola", "admin":true', 'total' => '3', 'code' => 'x"y'],
        );

        $this->assertStringContainsString('done', $xml);
    }

    public function test_parameters_given_as_an_object_are_resolved_value_by_value(): void
    {
        $this->expectToolArguments(['filter' => ['name' => 'Ana "la jefa"'], 'limit' => 5]);

        $this->runMcpStep(['filter' => ['name' => '{{speech}}'], 'limit' => 5], ['speech' => 'Ana "la jefa"']);
    }

    public function test_invalid_parameters_never_reach_the_tool(): void
    {
        $mcp = Mockery::mock(McpToolService::class);
        $mcp->shouldNotReceive('callTool');
        $this->app->instance(McpToolService::class, $mcp);

        $xml = $this->runMcpStep('{"schema": oops', []);

        $this->assertStringContainsString('MCP tool call failed.', $xml);
        $this->assertStringContainsString('<Redirect>', $xml);
    }

    /** @param array<string, mixed> $arguments */
    private function expectToolArguments(array $arguments): void
    {
        $mcp = Mockery::mock(McpToolService::class);
        $mcp->shouldReceive('callTool')->once()->with('sqlite', 'query', $arguments)
            ->andReturn(['content' => [], 'isError' => false, 'text' => 'done']);
        $this->app->instance(McpToolService::class, $mcp);
    }

    /**
     * @param  string|array<string, mixed>  $parameters
     * @param  array<string, mixed>  $context
     */
    private function runMcpStep(string|array $parameters, array $context): string
    {
        $flow = new Flow(
            id: 'flow-1',
            tenantId: 'tenant-1',
            name: 'MCP Flow',
            description: null,
            phoneNumber: null,
            config: FlowConfig::fromArray([
                'start_step' => 's1',
                'steps' => [
                    's1' => [
                        'id' => 's1',
                        'type' => 'mcp_tool',
                        'config' => ['server' => 'sqlite', 'tool' => 'query', 'parameters' => $parameters],
                        'next' => 'hangup',
                    ],
                    'hangup' => ['id' => 'hangup', 'type' => 'hangup'],
                ],
            ]),
        );
        $call = new Call(
            id: 'call-1',
            tenantId: 'tenant-1',
            flowId: 'flow-1',
            callSid: new CallSid('CA'.str_repeat('c', 32)),
            fromNumber: new PhoneNumber('+15550001111'),
            toNumber: new PhoneNumber('+15551234567'),
        );
        $call->setContext($context);

        return (string) $this->app->make(FlowExecutor::class)->executeStep('s1', $flow, $call);
    }
}
