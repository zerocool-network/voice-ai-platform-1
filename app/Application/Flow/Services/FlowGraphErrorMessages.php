<?php

namespace App\Application\Flow\Services;

use InvalidArgumentException;

final class FlowGraphErrorMessages
{
    /**
     * @param  list<array{step_id: ?string, field: string, message: string, code?: string, params?: array<string, mixed>}>  $errors
     * @return list<array{step_id: ?string, field: string, message: string, code?: string, params?: array<string, mixed>}>
     */
    public function translate(array $errors): array
    {
        return array_map(function (array $error): array {
            $error['message'] = $this->message($error);

            return $error;
        }, $errors);
    }

    /**
     * @param  list<array{step_id: ?string, field: string, message: string, code?: string, params?: array<string, mixed>}>  $errors
     */
    public function first(array $errors): string
    {
        $translated = $this->translate($errors);

        return $translated[0]['message'] ?? '';
    }

    /**
     * @param  array{step_id?: ?string, field?: string, message: string, code?: string, params?: array<string, mixed>}  $error
     */
    public function message(array $error): string
    {
        $code = $error['code'] ?? null;
        $params = is_array($error['params'] ?? null) ? $error['params'] : [];

        return match ($code) {
            'graph_step_not_object' => __('ui.graph_error_step_not_object'),
            'graph_unknown_type' => __('ui.graph_error_unknown_type', ['type' => (string) ($params['type'] ?? '')]),
            'graph_agent_id_required' => __('ui.graph_error_agent_id_required'),
            'graph_successor_missing' => __('ui.graph_error_successor_missing', ['target' => (string) ($params['target'] ?? '')]),
            'graph_terminal_unreachable' => __('ui.graph_error_terminal_unreachable', ['id' => (string) ($params['id'] ?? '')]),
            'graph_missing_terminal' => __('ui.graph_error_missing_terminal'),
            default => $error['message'],
        };
    }

    public function fromConfigException(InvalidArgumentException $exception): string
    {
        $message = $exception->getMessage();

        if ($message === 'Flow must have at least one step') {
            return __('ui.graph_error_no_steps');
        }

        if ($message === 'Missing start_step') {
            return __('ui.graph_error_missing_start');
        }

        if ($message === 'Missing steps') {
            return __('ui.graph_error_missing_steps');
        }

        if (preg_match("/^Start step '(.+)' not found in steps$/", $message, $matches) === 1) {
            return __('ui.graph_error_start_missing', ['step' => $matches[1]]);
        }

        return $message;
    }
}
