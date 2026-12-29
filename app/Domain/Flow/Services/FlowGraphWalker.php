<?php

namespace App\Domain\Flow\Services;

use App\Application\Flow\Services\SharedFlowLogic;

class FlowGraphWalker
{
    use SharedFlowLogic {
        evaluateExpression as private evaluateSharedExpression;
    }

    /** @var array<string, mixed> */
    private array $variables = [];

    /**
     * @param  array<string, mixed>  $step
     * @param  array<string, mixed>  $variables
     */
    public function nextStepId(array $step, ?string $digits, array $variables = []): ?string
    {
        $this->variables = $variables;

        $stepType = (string) ($step['type'] ?? '');
        $config = is_array($step['config'] ?? null) ? $step['config'] : [];

        return match ($stepType) {
            'condition' => $this->evaluateCondition($config),
            'goto' => $config['target'] ?? $step['next'] ?? null,
            'transfer', 'hangup', 'voice_agent' => null,
            default => $this->resolveNextByDigits($step, $digits),
        };
    }

    /** @return array<string, mixed> */
    protected function sharedVariables(): array
    {
        return $this->variables;
    }

    protected function evaluateExpression(string $expression): bool
    {
        $normalized = trim($expression);

        if ($normalized === '') {
            return true;
        }

        if (! str_contains($normalized, '{{')) {
            $normalized = '{{'.$normalized.'}}';
        }

        return $this->evaluateSharedExpression($normalized);
    }

    /**
     * @param  array<string, mixed>  $step
     */
    private function resolveNextByDigits(array $step, ?string $digits): ?string
    {
        $options = $step['config']['options'] ?? null;

        if ($digits !== null && is_array($options) && isset($options[$digits])) {
            return is_string($options[$digits]) ? $options[$digits] : null;
        }

        $next = $step['next'] ?? null;

        return is_string($next) ? $next : null;
    }
}
