<?php

namespace App\Http\Requests;

use App\Application\Flow\Services\FlowGraphErrorMessages;
use App\Application\Flow\Services\FlowSpeechLocale;
use App\Domain\Flow\Services\FlowGraphValidator;
use App\Domain\Flow\Services\FlowTemplates;
use App\Domain\Flow\ValueObjects\FlowConfig;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

class FlowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('language')) {
            $this->merge([
                'language' => FlowSpeechLocale::fromAppLocale(app()->getLocale()),
            ]);
        } else {
            $this->merge([
                'language' => FlowSpeechLocale::bcp47($this->input('language')),
            ]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'language' => ['required', 'string', 'max:10', Rule::in(FlowSpeechLocale::allowed())],
            'is_active' => ['boolean'],
            'config' => ['nullable', 'json'],
            'template_id' => ['nullable', 'string', 'max:50'],
            'change_description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $config = $this->graphConfigToValidate();
                if ($config === null) {
                    return;
                }

                try {
                    $flowConfig = FlowConfig::fromArray($config);
                } catch (InvalidArgumentException $exception) {
                    $validator->errors()->add('config', (new FlowGraphErrorMessages)->fromConfigException($exception));

                    return;
                }

                foreach ((new FlowGraphErrorMessages)->translate((new FlowGraphValidator)->validate($flowConfig)) as $error) {
                    $validator->errors()->add('config', $error['message']);
                }
            },
        ];
    }

    /** @return array<string, mixed>|null */
    private function graphConfigToValidate(): ?array
    {
        if ($this->filled('config')) {
            $decoded = is_string($this->input('config'))
                ? json_decode($this->input('config'), true)
                : $this->input('config');

            return is_array($decoded) ? $decoded : null;
        }

        if (! $this->filled('template_id')) {
            return null;
        }

        foreach (FlowTemplates::all() as $template) {
            if ($template['id'] === $this->input('template_id')) {
                return $template['config'];
            }
        }

        return null;
    }
}
