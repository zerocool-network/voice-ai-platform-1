<?php

namespace Tests\Unit\Domain\Flow;

use App\Domain\Flow\Services\FlowGraphValidator;
use App\Domain\Flow\ValueObjects\FlowConfig;
use PHPUnit\Framework\TestCase;

class FlowGraphValidatorTest extends TestCase
{
    public function test_missing_next_target_is_invalid(): void
    {
        $config = FlowConfig::fromArray([
            'start_step' => 's1',
            'steps' => [
                's1' => ['id' => 's1', 'type' => 'say', 'config' => ['text' => 'Hi'], 'next' => 'missing'],
                'hangup' => ['id' => 'hangup', 'type' => 'hangup', 'config' => []],
            ],
        ]);

        $errors = (new FlowGraphValidator)->validate($config);

        $this->assertNotSame([], $errors);
    }

    public function test_unreachable_hangup_is_invalid(): void
    {
        $config = FlowConfig::fromArray([
            'start_step' => 's1',
            'steps' => [
                's1' => ['id' => 's1', 'type' => 'say', 'config' => ['text' => 'Hi'], 'next' => null],
                'hangup' => ['id' => 'hangup', 'type' => 'hangup', 'config' => []],
            ],
        ]);

        $errors = (new FlowGraphValidator)->validate($config);

        $this->assertNotSame([], $errors);
    }

    public function test_reachable_transfer_without_hangup_is_valid(): void
    {
        $config = FlowConfig::fromArray([
            'start_step' => 's1',
            'steps' => [
                's1' => ['id' => 's1', 'type' => 'say', 'config' => ['text' => 'Hi'], 'next' => 'xfer'],
                'xfer' => ['id' => 'xfer', 'type' => 'transfer', 'config' => ['destination' => 'number', 'value' => '+15551212'], 'next' => null],
            ],
        ]);

        $errors = (new FlowGraphValidator)->validate($config);

        $this->assertSame([], $errors);
    }

    public function test_unknown_step_type_is_invalid(): void
    {
        $config = FlowConfig::fromArray([
            'start_step' => 's1',
            'steps' => [
                's1' => ['id' => 's1', 'type' => 'telepathy', 'config' => [], 'next' => 'hangup'],
                'hangup' => ['id' => 'hangup', 'type' => 'hangup', 'config' => []],
            ],
        ]);

        $errors = (new FlowGraphValidator)->validate($config);

        $this->assertNotSame([], $errors);
    }

    public function test_voice_agent_without_agent_id_is_invalid(): void
    {
        $config = FlowConfig::fromArray([
            'start_step' => 'agent',
            'steps' => [
                'agent' => ['id' => 'agent', 'type' => 'voice_agent', 'config' => ['welcome_greeting' => 'Hi'], 'next' => null],
            ],
        ]);

        $errors = (new FlowGraphValidator)->validate($config);

        $this->assertNotSame([], $errors);
    }

    public function test_reachable_voice_agent_with_agent_id_is_valid_terminal(): void
    {
        $config = FlowConfig::fromArray([
            'start_step' => 'agent',
            'steps' => [
                'agent' => ['id' => 'agent', 'type' => 'voice_agent', 'config' => ['agent_id' => 'agent_123'], 'next' => null],
            ],
        ]);

        $errors = (new FlowGraphValidator)->validate($config);

        $this->assertSame([], $errors);
    }

    public function test_missing_goto_digit_and_condition_targets_are_invalid(): void
    {
        $config = FlowConfig::fromArray([
            'start_step' => 'menu',
            'steps' => [
                'menu' => [
                    'id' => 'menu',
                    'type' => 'ask',
                    'config' => ['prompt' => 'Press 1', 'options' => ['1' => 'missing-digit']],
                    'next' => 'branch',
                ],
                'branch' => [
                    'id' => 'branch',
                    'type' => 'condition',
                    'config' => [
                        'branches' => [['label' => 'Yes', 'expression' => "input == '1'", 'next' => 'missing-branch']],
                        'elseNext' => 'missing-else',
                    ],
                    'next' => null,
                ],
                'jump' => ['id' => 'jump', 'type' => 'goto', 'config' => ['target' => 'missing-goto'], 'next' => null],
                'hangup' => ['id' => 'hangup', 'type' => 'hangup', 'config' => []],
            ],
        ]);

        $errors = (new FlowGraphValidator)->validate($config);

        $this->assertNotSame([], $errors);
    }

    public function test_transfer_config_target_is_a_dial_destination_not_a_step_id(): void
    {
        $config = FlowConfig::fromArray([
            'start_step' => 'xfer',
            'steps' => [
                'xfer' => ['id' => 'xfer', 'type' => 'transfer', 'config' => ['destination' => 'number', 'target' => '+15551212'], 'next' => null],
            ],
        ]);

        $errors = (new FlowGraphValidator)->validate($config);

        $this->assertSame([], $errors);
    }

    public function test_valid_say_then_hangup_has_no_errors(): void
    {
        $config = FlowConfig::fromArray([
            'start_step' => 's1',
            'steps' => [
                's1' => ['id' => 's1', 'type' => 'say', 'config' => ['text' => 'Hi'], 'next' => 'hangup'],
                'hangup' => ['id' => 'hangup', 'type' => 'hangup', 'config' => []],
            ],
        ]);

        $errors = (new FlowGraphValidator)->validate($config);

        $this->assertSame([], $errors);
    }
}
