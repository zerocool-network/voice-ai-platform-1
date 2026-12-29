<?php

namespace App\Domain\Flow\Services;

/**
 * Maps a caller's answer to an ask/gather step onto the call variables.
 */
class PromptInputCapture
{
    private const PROMPT_TYPES = ['ask', 'gather'];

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

            return $variables;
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
