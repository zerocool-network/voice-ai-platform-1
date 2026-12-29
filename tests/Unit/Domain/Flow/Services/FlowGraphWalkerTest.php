<?php

namespace Tests\Unit\Domain\Flow\Services;

use App\Domain\Flow\Services\FlowGraphWalker;
use PHPUnit\Framework\TestCase;

class FlowGraphWalkerTest extends TestCase
{
    public function test_goto_prefers_config_target_over_next(): void
    {
        $walker = new FlowGraphWalker;

        $next = $walker->nextStepId([
            'type' => 'goto',
            'config' => ['target' => 'end'],
            'next' => 'other',
        ], null, []);

        $this->assertSame('end', $next);
    }

    public function test_digit_option_is_followed_when_present(): void
    {
        $walker = new FlowGraphWalker;

        $next = $walker->nextStepId([
            'type' => 'ask',
            'config' => ['options' => ['1' => 'sales', '2' => 'support']],
            'next' => 'invalid',
        ], '1', []);

        $this->assertSame('sales', $next);
    }

    public function test_missing_digit_option_falls_back_to_next(): void
    {
        $walker = new FlowGraphWalker;

        $next = $walker->nextStepId([
            'type' => 'gather',
            'config' => ['options' => ['1' => 'sales']],
            'next' => 'invalid',
        ], '9', []);

        $this->assertSame('invalid', $next);
    }

    public function test_condition_uses_shared_flow_logic_against_variables(): void
    {
        $walker = new FlowGraphWalker;

        $next = $walker->nextStepId([
            'type' => 'condition',
            'config' => [
                'branches' => [
                    ['expression' => '{{input == 1}}', 'next' => 'support'],
                    ['expression' => '{{input == 2}}', 'next' => 'billing'],
                ],
                'elseNext' => 'invalid',
            ],
            'next' => null,
        ], '2', ['input' => '2']);

        $this->assertSame('billing', $next);
    }

    public function test_condition_falls_back_to_else_when_no_branch_matches(): void
    {
        $walker = new FlowGraphWalker;

        $next = $walker->nextStepId([
            'type' => 'condition',
            'config' => [
                'branches' => [
                    ['expression' => '{{input == 1}}', 'next' => 'support'],
                ],
                'elseNext' => 'invalid',
            ],
            'next' => null,
        ], '9', ['input' => '9']);

        $this->assertSame('invalid', $next);
    }

    public function test_transfer_has_no_successor(): void
    {
        $walker = new FlowGraphWalker;

        $next = $walker->nextStepId([
            'type' => 'transfer',
            'config' => ['destination' => 'number', 'value' => '+15551212'],
            'next' => 'after',
        ], null, []);

        $this->assertNull($next);
    }

    public function test_voice_agent_has_no_successor(): void
    {
        $walker = new FlowGraphWalker;

        $next = $walker->nextStepId([
            'type' => 'voice_agent',
            'config' => ['agent_id' => 'agent_123'],
            'next' => 'after',
        ], null, []);

        $this->assertNull($next);
    }
}
