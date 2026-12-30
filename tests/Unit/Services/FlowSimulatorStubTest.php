<?php

namespace Tests\Unit\Services;

use App\Domain\Flow\ValueObjects\FlowConfig;
use App\Services\FlowSimulator;
use PHPUnit\Framework\TestCase;

class FlowSimulatorStubTest extends TestCase
{
    public function test_simulator_stubs_mcp_voice_agent_analyze_and_memory(): void
    {
        $config = FlowConfig::fromArray([
            'start_step' => 'mcp',
            'steps' => [
                'mcp' => [
                    'id' => 'mcp',
                    'type' => 'mcp_tool',
                    'config' => ['server' => 'demo', 'tool' => 'ping'],
                    'next' => 'agent',
                ],
                'agent' => [
                    'id' => 'agent',
                    'type' => 'voice_agent',
                    'config' => ['welcome_greeting' => 'Hi'],
                    'next' => 'analyze',
                ],
                'analyze' => [
                    'id' => 'analyze',
                    'type' => 'analyze',
                    'config' => [],
                    'next' => 'memory',
                ],
                'memory' => [
                    'id' => 'memory',
                    'type' => 'memory',
                    'config' => [],
                    'next' => 'hangup',
                ],
                'hangup' => ['id' => 'hangup', 'type' => 'hangup', 'config' => []],
            ],
        ]);

        $results = (new FlowSimulator)->simulate($config);
        $types = array_column($results, 'type');

        $this->assertSame(['mcp_tool', 'voice_agent'], $types);
        $this->assertSame('ok', $results[0]['status']);
        $this->assertSame('ok', $results[1]['status']);
        $this->assertStringContainsString('simulated', $results[0]['output']);
    }

    public function test_simulator_follows_goto_target(): void
    {
        $config = FlowConfig::fromArray([
            'start_step' => 'jump',
            'steps' => [
                'jump' => ['id' => 'jump', 'type' => 'goto', 'config' => ['target' => 'end'], 'next' => null],
                'end' => ['id' => 'end', 'type' => 'hangup', 'config' => []],
            ],
        ]);

        $results = (new FlowSimulator)->simulate($config);
        $ids = array_column($results, 'step_id');

        $this->assertSame(['jump', 'end'], $ids);
    }

    public function test_simulator_prefers_goto_target_over_next(): void
    {
        $config = FlowConfig::fromArray([
            'start_step' => 'jump',
            'steps' => [
                'jump' => ['id' => 'jump', 'type' => 'goto', 'config' => ['target' => 'end'], 'next' => 'other'],
                'other' => ['id' => 'other', 'type' => 'say', 'config' => ['text' => 'Wrong path'], 'next' => 'end'],
                'end' => ['id' => 'end', 'type' => 'hangup', 'config' => []],
            ],
        ]);

        $results = (new FlowSimulator)->simulate($config);

        $this->assertSame(['jump', 'end'], array_column($results, 'step_id'));
    }

    public function test_simulator_goto_cycle_is_bounded_by_loop_detection(): void
    {
        $config = FlowConfig::fromArray([
            'start_step' => 'jump',
            'steps' => [
                'jump' => ['id' => 'jump', 'type' => 'goto', 'config' => ['target' => 'back'], 'next' => null],
                'back' => ['id' => 'back', 'type' => 'goto', 'config' => ['target' => 'jump'], 'next' => null],
            ],
        ]);

        $results = (new FlowSimulator)->simulate($config);
        $lastResult = $results[count($results) - 1];
        $stepIds = array_values(array_filter(array_column($results, 'step_id')));

        $this->assertGreaterThan(2, count($stepIds));
        $this->assertSame('ui.simulation_max_steps', $lastResult['output_key']);
        $this->assertContains('jump', $stepIds);
        $this->assertContains('back', $stepIds);
    }

    public function test_simulator_follows_gather_then_hangup(): void
    {
        $config = FlowConfig::fromArray([
            'start_step' => 'digits',
            'steps' => [
                'digits' => [
                    'id' => 'digits',
                    'type' => 'gather',
                    'config' => ['prompt' => 'Press 1'],
                    'next' => 'end',
                ],
                'end' => ['id' => 'end', 'type' => 'hangup', 'config' => []],
            ],
        ]);

        $results = (new FlowSimulator)->simulate($config);

        $this->assertSame(['gather', 'hangup'], array_column($results, 'type'));
        $this->assertSame('Press 1', $results[0]['output']);
        $this->assertSame('ui.simulation_call_ended', $results[1]['output_key']);
    }

    public function test_simulator_follows_digit_option(): void
    {
        $config = FlowConfig::fromArray([
            'start_step' => 'menu',
            'steps' => [
                'menu' => [
                    'id' => 'menu',
                    'type' => 'ask',
                    'config' => [
                        'prompt' => 'Press 1',
                        'options' => ['1' => 'sales'],
                    ],
                    'next' => 'invalid',
                ],
                'sales' => ['id' => 'sales', 'type' => 'say', 'config' => ['text' => 'Sales'], 'next' => 'end'],
                'invalid' => ['id' => 'invalid', 'type' => 'say', 'config' => ['text' => 'Invalid'], 'next' => 'end'],
                'end' => ['id' => 'end', 'type' => 'hangup', 'config' => []],
            ],
        ]);

        $results = (new FlowSimulator)->simulate($config, ['digits' => '1']);

        $this->assertSame(['menu', 'sales', 'end'], array_column($results, 'step_id'));
    }

    public function test_simulator_evaluates_condition_with_scenario_variables(): void
    {
        $config = FlowConfig::fromArray([
            'start_step' => 'route',
            'steps' => [
                'route' => [
                    'id' => 'route',
                    'type' => 'condition',
                    'config' => [
                        'branches' => [
                            ['expression' => '{{input == 1}}', 'next' => 'first'],
                            ['expression' => '{{input == 2}}', 'next' => 'second'],
                        ],
                        'elseNext' => 'other',
                    ],
                    'next' => null,
                ],
                'first' => ['id' => 'first', 'type' => 'hangup', 'config' => []],
                'second' => ['id' => 'second', 'type' => 'hangup', 'config' => []],
                'other' => ['id' => 'other', 'type' => 'hangup', 'config' => []],
            ],
        ]);

        $results = (new FlowSimulator)->simulate($config, [
            'variables' => ['input' => '2'],
        ]);

        $this->assertSame(['route', 'second'], array_column($results, 'step_id'));
    }

    public function test_simulator_records_mocked_mcp_failure(): void
    {
        $config = FlowConfig::fromArray([
            'start_step' => 'mcp',
            'steps' => [
                'mcp' => [
                    'id' => 'mcp',
                    'type' => 'mcp_tool',
                    'config' => ['server' => 'demo', 'tool' => 'ping'],
                    'next' => 'end',
                ],
                'end' => ['id' => 'end', 'type' => 'hangup', 'config' => []],
            ],
        ]);

        $results = (new FlowSimulator)->simulate($config, [
            'mocks' => [
                'mcp' => ['ok' => false, 'error' => 'mcp-timeout'],
            ],
        ]);

        $this->assertSame('error', $results[0]['status']);
        $this->assertSame('mcp-timeout', $results[0]['error']);
        $this->assertSame('end', $results[1]['step_id']);
    }

    public function test_simulator_ends_a_silent_loop_like_a_real_call(): void
    {
        $config = FlowConfig::fromArray([
            'start_step' => 'ask',
            'steps' => [
                'ask' => ['id' => 'ask', 'type' => 'ask', 'config' => ['prompt' => '¿Sigues ahí?', 'inputType' => 'speech'], 'next' => 'reply'],
                'reply' => ['id' => 'reply', 'type' => 'llm', 'config' => [], 'next' => 'ask'],
            ],
        ]);

        $results = (new FlowSimulator)->simulate($config);

        $this->assertSame(['ask', 'llm', 'ask', 'llm', 'ask', 'hangup'], array_column($results, 'type'));
        $this->assertSame('ui.simulation_no_input_limit', $results[5]['output_key']);
        $this->assertSame('warning', end($results)['status']);
    }
}
