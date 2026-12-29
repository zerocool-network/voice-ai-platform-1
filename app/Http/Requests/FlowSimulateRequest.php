<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FlowSimulateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'digits' => ['nullable', 'string', 'max:32'],
            'speech' => ['nullable', 'string', 'max:500'],
            'variables' => ['nullable', 'array'],
            'mocks' => ['nullable', 'array'],
        ];
    }

    /**
     * @return array{digits: ?string, speech: ?string, variables: array<string, mixed>, mocks: array<string, mixed>}
     */
    public function scenario(): array
    {
        $validated = $this->validated();
        $digits = $validated['digits'] ?? $this->query('digits');
        $speech = $validated['speech'] ?? $this->query('speech');
        $variables = $validated['variables'] ?? [];
        $mocks = $validated['mocks'] ?? [];

        return [
            'digits' => is_string($digits) && $digits !== '' ? $digits : null,
            'speech' => is_string($speech) && $speech !== '' ? $speech : null,
            'variables' => is_array($variables) ? $variables : [],
            'mocks' => is_array($mocks) ? $mocks : [],
        ];
    }
}
