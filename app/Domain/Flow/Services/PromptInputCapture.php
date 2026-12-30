<?php

namespace App\Domain\Flow\Services;

/**
 * Maps a caller's answer to an ask/gather step onto the call variables.
 */
class PromptInputCapture
{
    /** Context key holding how many times in a row each prompt went unanswered. */
    public const UNANSWERED_KEY = 'unanswered_prompts';

    private const PROMPT_TYPES = ['ask', 'gather'];

    public function __construct(private readonly int $maxUnanswered = 3) {}

    /**
     * An unanswered prompt clears its previous answer, so a loop never branches on stale input.
     *
     * @param  array<string, mixed>  $step
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     */
    public function capture(array $step, ?string $digits, ?string $speech, array $variables): array
    {
        $digits = $digits === '' ? null : $digits;
        $speech = $speech === '' ? null : $speech;

        if ($this->isPrompt($step) && $digits === null && $speech === null) {
            unset($variables['digits'], $variables['speech'], $variables['input']);
            unset($variables[$this->variableName($step) ?? '']);

            return $this->countUnanswered($step, $variables);
        }

        if ($digits !== null || $speech !== null) {
            unset($variables[self::UNANSWERED_KEY]);
        }

        if ($digits !== null) {
            $variables['digits'] = $digits;
            $variables['input'] = $digits;
        }

        if ($speech !== null) {
            $variables['speech'] = $speech;
            $variables['input'] = $speech;
        }

        return $this->captureNamedAnswer($step, $digits, $speech, $variables);
    }

    /**
     * @param  array<string, mixed>  $step
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     */
    public function captureNamedAnswer(array $step, ?string $digits, ?string $speech, array $variables): array
    {
        if (! $this->isPrompt($step)) {
            return $variables;
        }

        $answer = ($step['config']['inputType'] ?? 'dtmf') === 'speech' ? $speech : $digits;
        $variable = $this->variableName($step);

        if ($variable !== null && $answer !== null && $answer !== '') {
            $variables[$variable] = $answer;
        }

        return $variables;
    }

    /**
     * Counted per prompt: a flow that offers other prompts or an operator after a silence is not cut short.
     *
     * @param  array<string, mixed>  $step
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     */
    public function countUnanswered(array $step, array $variables): array
    {
        if ($this->isPrompt($step)) {
            $variables[self::UNANSWERED_KEY][$step['id']] = $this->unanswered($step, $variables) + 1;
        }

        return $variables;
    }

    /**
     * @param  array<string, mixed>  $step
     * @param  array<string, mixed>  $variables
     */
    public function silenceLimitReached(array $step, array $variables): bool
    {
        return $this->isPrompt($step) && $this->unanswered($step, $variables) >= $this->maxUnanswered;
    }

    /**
     * @param  array<string, mixed>  $step
     * @param  array<string, mixed>  $variables
     */
    private function unanswered(array $step, array $variables): int
    {
        return (int) ($variables[self::UNANSWERED_KEY][$step['id']] ?? 0);
    }

    /** @param  array<string, mixed>  $step */
    private function isPrompt(array $step): bool
    {
        return in_array($step['type'] ?? null, self::PROMPT_TYPES, true);
    }

    /** @param  array<string, mixed>  $step */
    private function variableName(array $step): ?string
    {
        $variable = $step['config']['variable'] ?? null;

        return is_string($variable) && $variable !== '' ? $variable : null;
    }
}
