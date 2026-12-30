<?php

namespace App\Domain\Flow\Services;

use App\Domain\Flow\ValueObjects\FlowConfig;
use App\Domain\Flow\ValueObjects\StepType;

class FlowGraphValidator
{
    /** @var list<string> */
    private const TERMINAL_TYPES = ['hangup', 'transfer', 'voice_agent'];

    /**
     * @return list<array{step_id: ?string, field: string, message: string, code: string, params: array<string, string>}>
     */
    public function validate(FlowConfig $config): array
    {
        $errors = [];
        $steps = $config->steps();

        foreach ($steps as $stepId => $step) {
            $id = (string) $stepId;

            if (! is_array($step)) {
                $errors[] = $this->error($id, 'step', 'Step payload must be an object', 'graph_step_not_object');

                continue;
            }

            $type = isset($step['type']) ? (string) $step['type'] : '';

            if (StepType::tryFrom($type) === null) {
                $errors[] = $this->error($id, 'type', "Unknown step type '{$type}'", 'graph_unknown_type', ['type' => $type]);
            }

            if ($type === StepType::VoiceAgent->value) {
                $agentId = $step['config']['agent_id'] ?? '';
                if (! is_string($agentId) || trim($agentId) === '') {
                    $errors[] = $this->error($id, 'config.agent_id', 'Voice agent steps require an agent_id', 'graph_agent_id_required');
                }
            }

            foreach ($this->referencedSuccessors($step) as $field => $target) {
                if (! array_key_exists($target, $steps)) {
                    $errors[] = $this->error($id, $field, "Successor '{$target}' does not exist", 'graph_successor_missing', ['target' => $target]);
                }
            }
        }

        $reachable = $this->reachableStepIds($config);
        $hasReachableTerminal = false;

        foreach ($steps as $stepId => $step) {
            if (! is_array($step)) {
                continue;
            }

            $type = isset($step['type']) ? (string) $step['type'] : '';
            if (! in_array($type, self::TERMINAL_TYPES, true)) {
                continue;
            }

            $id = (string) $stepId;
            if (! isset($reachable[$id])) {
                $errors[] = $this->error($id, 'reachability', "Terminal step '{$id}' is unreachable from start_step", 'graph_terminal_unreachable', ['id' => $id]);

                continue;
            }

            $hasReachableTerminal = true;
        }

        if (! $hasReachableTerminal) {
            $errors[] = $this->error(null, 'start_step', 'Flow must reach a hangup, transfer, or voice_agent terminal', 'graph_missing_terminal');
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $step
     * @return array<string, string>
     */
    private function referencedSuccessors(array $step): array
    {
        $successors = [];
        $config = is_array($step['config'] ?? null) ? $step['config'] : [];

        $this->rememberSuccessor($successors, 'next', $step['next'] ?? null);

        $branches = $config['branches'] ?? [];
        if (is_array($branches)) {
            foreach ($branches as $index => $branch) {
                if (! is_array($branch)) {
                    continue;
                }

                $this->rememberSuccessor($successors, "config.branches.{$index}.next", $branch['next'] ?? null);
            }
        }

        $this->rememberSuccessor($successors, 'config.elseNext', $config['elseNext'] ?? null);

        // Transfer reuses config.target as a dial destination, not a step id (`FlowExecutor::transferStep`).
        if (($step['type'] ?? '') === StepType::Goto->value) {
            $this->rememberSuccessor($successors, 'config.target', $config['target'] ?? null);
        }

        $options = $config['options'] ?? [];
        if (is_array($options)) {
            foreach ($options as $digit => $target) {
                $this->rememberSuccessor($successors, 'config.options.'.$digit, $target);
            }
        }

        return $successors;
    }

    /**
     * @param  array<string, string>  $successors
     */
    private function rememberSuccessor(array &$successors, string $field, mixed $target): void
    {
        if (! is_string($target) && ! is_int($target)) {
            return;
        }

        $value = trim((string) $target);
        if ($value === '') {
            return;
        }

        $successors[$field] = $value;
    }

    /**
     * @return array<string, true>
     */
    private function reachableStepIds(FlowConfig $config): array
    {
        $steps = $config->steps();
        /** @var list<string> $queue */
        $queue = [$config->startStep()];
        $reachable = [];

        while ($queue !== []) {
            $current = array_shift($queue);
            if (isset($reachable[$current]) || ! isset($steps[$current]) || ! is_array($steps[$current])) {
                continue;
            }

            $reachable[$current] = true;

            foreach ($this->referencedSuccessors($steps[$current]) as $target) {
                if (! isset($reachable[$target])) {
                    $queue[] = $target;
                }
            }
        }

        return $reachable;
    }

    /**
     * @param  array<string, string>  $params
     * @return array{step_id: ?string, field: string, message: string, code: string, params: array<string, string>}
     */
    private function error(?string $stepId, string $field, string $message, string $code, array $params = []): array
    {
        return [
            'step_id' => $stepId,
            'field' => $field,
            'message' => $message,
            'code' => $code,
            'params' => $params,
        ];
    }
}
