<?php

namespace App\Services;

use App\Domain\Flow\Services\FlowGraphWalker;
use App\Domain\Flow\Services\PromptInputCapture;
use App\Domain\Flow\ValueObjects\FlowConfig;

class FlowSimulator
{
    public function __construct(
        private readonly FlowGraphWalker $walker = new FlowGraphWalker,
        private readonly PromptInputCapture $promptInputCapture = new PromptInputCapture,
    ) {}

    /**
     * @param  array{digits?: ?string, speech?: ?string, variables?: array<string, mixed>, mocks?: array<string, mixed>}  $scenario
     * @return array<int, array<string, mixed>>
     */
    public function simulate(FlowConfig $config, array $scenario = []): array
    {
        $steps = $config->steps();
        $startStep = $config->startStep();

        if (! isset($steps[$startStep])) {
            return [[
                'step_id' => $startStep,
                'type' => 'error',
                'status' => 'error',
                'error' => 'Start step not found',
                'error_key' => 'ui.simulation_start_missing',
            ]];
        }

        $maxSteps = 20;
        $currentStepId = $startStep;
        $results = [];
        $context = is_array($scenario['variables'] ?? null) ? $scenario['variables'] : [];
        $digits = is_string($scenario['digits'] ?? null) ? $scenario['digits'] : null;
        $speech = is_string($scenario['speech'] ?? null) ? $scenario['speech'] : null;
        $mocks = is_array($scenario['mocks'] ?? null) ? $scenario['mocks'] : [];

        if ($digits !== null && $digits !== '') {
            $context['digits'] = $digits;
            $context['input'] = $digits;
        }

        if ($speech !== null && $speech !== '') {
            $context['speech'] = $speech;
            $context['input'] = $speech;
        }

        while ($currentStepId !== null && $maxSteps > 0) {
            $maxSteps--;

            if (! isset($steps[$currentStepId])) {
                $results[] = [
                    'step_id' => $currentStepId,
                    'type' => 'error',
                    'status' => 'error',
                    'output' => "Step {$currentStepId} not found",
                    'output_key' => 'ui.simulation_step_missing',
                    'output_params' => ['step' => $currentStepId],
                    'error' => 'Step not found in config',
                    'error_key' => 'ui.simulation_step_missing_error',
                ];

                break;
            }

            $step = $steps[$currentStepId];
            $stepType = $step['type'] ?? 'unknown';
            $stepConfig = is_array($step['config'] ?? null) ? $step['config'] : [];

            $context = $this->promptInputCapture->captureNamedAnswer($step, $digits, $speech, $context);

            $result = $this->simulateStep($currentStepId, $stepType, $stepConfig, $context, $mocks);

            $results[] = array_merge([
                'step_id' => $currentStepId,
                'type' => $stepType,
            ], $result);

            if (! $this->isAnswered($stepConfig, $context)) {
                $context = $this->promptInputCapture->countUnanswered($step, $context);
            }

            if ($this->promptInputCapture->silenceLimitReached($step, $context)) {
                $results[] = [
                    'step_id' => $currentStepId,
                    'type' => 'hangup',
                    'status' => 'warning',
                    'output' => 'Call ended: no answer after repeated prompts',
                    'output_key' => 'ui.simulation_no_input_limit',
                ];

                break;
            }

            if (in_array($stepType, ['hangup', 'transfer', 'voice_agent'], true)) {
                break;
            }

            $currentStepId = $this->walker->nextStepId($step, $digits, $context);
        }

        if ($maxSteps === 0 && $currentStepId !== null) {
            $results[] = [
                'step_id' => null,
                'type' => 'warning',
                'status' => 'warning',
                'output' => 'Max steps reached — possible infinite flow',
                'output_key' => 'ui.simulation_max_steps',
            ];
        }

        return $results;
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $context
     */
    private function isAnswered(array $config, array $context): bool
    {
        $variable = $config['variable'] ?? null;

        return isset($context['input']) || (is_string($variable) && isset($context[$variable]));
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $context
     * @param  array<string, mixed>  $mocks
     * @return array<string, mixed>
     */
    private function simulateStep(string $stepId, string $type, array $config, array $context, array $mocks): array
    {
        if (in_array($type, ['mcp_tool', 'webhook', 'n8n_trigger', 'hubspot'], true)) {
            $mocked = $this->mockResult($stepId, $type, $mocks);
            if ($mocked !== null) {
                return $mocked;
            }
        }

        return match ($type) {
            'say' => $this->sayResult($config),
            'ask', 'gather' => $this->promptResult($config, $context),
            'llm' => [
                'output' => '(AI response: simulated by '.($config['model'] ?? 'model').')',
                'output_key' => 'ui.simulation_llm',
                'output_params' => ['model' => $config['model'] ?? 'model'],
                'status' => 'ok',
            ],
            'transfer' => [
                'output' => "Transfer to {$config['destination']}: ".($config['value'] ?? ''),
                'output_key' => 'ui.simulation_transfer',
                'output_params' => [
                    'destination' => (string) ($config['destination'] ?? ''),
                    'value' => (string) ($config['value'] ?? ''),
                ],
                'status' => 'ok',
            ],
            'webhook' => [
                'output' => '{'.($config['method'] ?? 'POST')."} {$config['url']} — body: ".($config['body'] ?? '{}'),
                'status' => 'ok',
            ],
            'knowledge' => [
                'output' => '(Knowledge lookup: '.($config['query'] ?? '').') — simulated result',
                'output_key' => 'ui.simulation_knowledge',
                'output_params' => ['query' => (string) ($config['query'] ?? '')],
                'status' => 'ok',
            ],
            'goto' => [
                'output' => 'Jump to '.($config['target'] ?? ''),
                'output_key' => 'ui.simulation_goto',
                'output_params' => ['target' => (string) ($config['target'] ?? '')],
                'status' => 'ok',
            ],
            'hangup' => [
                'output' => 'Call ended',
                'output_key' => 'ui.simulation_call_ended',
                'status' => 'ok',
            ],
            'condition' => [
                'output' => 'Evaluating branches',
                'output_key' => 'ui.simulation_condition',
                'status' => 'ok',
            ],
            'mcp_tool' => [
                'output' => '(MCP tool: '.($config['server'] ?? '?').'/'.($config['tool'] ?? '?').') — simulated',
                'output_key' => 'ui.simulation_mcp',
                'output_params' => [
                    'server' => (string) ($config['server'] ?? '?'),
                    'tool' => (string) ($config['tool'] ?? '?'),
                ],
                'status' => 'ok',
            ],
            'n8n_trigger' => [
                'output' => '(n8n trigger: '.($config['workflow_id'] ?? '?').') — simulated',
                'output_key' => 'ui.simulation_n8n',
                'output_params' => ['workflow' => (string) ($config['workflow_id'] ?? '?')],
                'status' => 'ok',
            ],
            'hubspot' => [
                'output' => '(HubSpot: '.($config['action'] ?? 'sync_call').') — simulated',
                'output_key' => 'ui.simulation_hubspot',
                'output_params' => ['action' => (string) ($config['action'] ?? 'sync_call')],
                'status' => 'ok',
            ],
            'voice_agent' => [
                'output' => '(Voice agent: '.($config['welcome_greeting'] ?? $config['welcomeGreeting'] ?? 'Hello').') — simulated',
                'output_key' => 'ui.simulation_voice_agent',
                'output_params' => [
                    'greeting' => (string) ($config['welcome_greeting'] ?? $config['welcomeGreeting'] ?? 'Hello'),
                ],
                'status' => 'ok',
            ],
            'analyze' => [
                'output' => '(Analyze step) — simulated',
                'output_key' => 'ui.simulation_analyze',
                'status' => 'ok',
            ],
            'memory' => [
                'output' => '(Memory recall) — simulated',
                'output_key' => 'ui.simulation_memory',
                'status' => 'ok',
            ],
            default => [
                'output' => "Unknown step type: {$type}",
                'output_key' => 'ui.simulation_unknown',
                'output_params' => ['type' => $type],
                'status' => 'error',
                'error' => 'Unknown step type',
                'error_key' => 'ui.simulation_unknown_error',
            ],
        };
    }

    /**
     * @param  array<string, mixed>  $mocks
     * @return array<string, mixed>|null
     */
    private function mockResult(string $stepId, string $type, array $mocks): ?array
    {
        $mock = $mocks[$stepId] ?? $mocks[$type] ?? null;

        if (! is_array($mock)) {
            return null;
        }

        $ok = (bool) ($mock['ok'] ?? true);

        if ($ok) {
            return [
                'output' => (string) ($mock['output'] ?? $mock['text'] ?? ''),
                'status' => 'ok',
            ];
        }

        $error = (string) ($mock['error'] ?? 'mocked tool failure');

        return [
            'output' => $error,
            'status' => 'error',
            'error' => $error,
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private function sayResult(array $config): array
    {
        $text = $config['text'] ?? null;

        if (is_string($text) && $text !== '') {
            return [
                'output' => $text,
                'status' => 'ok',
            ];
        }

        return [
            'output' => '(no text)',
            'output_key' => 'ui.simulation_no_text',
            'status' => 'ok',
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function promptResult(array $config, array $context): array
    {
        $prompt = $config['prompt'] ?? null;
        $result = [
            'mock_input' => (string) ($context['input'] ?? 'Simulated caller input'),
            'status' => 'ok',
        ];

        if (is_string($prompt) && $prompt !== '') {
            $result['output'] = $prompt;

            return $result;
        }

        $result['output'] = '(no prompt)';
        $result['output_key'] = 'ui.simulation_no_prompt';

        return $result;
    }
}
