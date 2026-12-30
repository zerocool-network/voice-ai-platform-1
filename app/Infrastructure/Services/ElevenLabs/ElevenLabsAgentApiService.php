<?php

namespace App\Infrastructure\Services\ElevenLabs;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class ElevenLabsAgentApiService
{
    private const BASE_URL = 'https://api.elevenlabs.io/v1';

    public function __construct(
        private readonly string $apiKey,
    ) {}

    /** @return list<array{agent_id: string, name?: string, conversation_config?: array<string, mixed>, platform_settings?: array<string, mixed>, metadata?: array<string, mixed>, workflow?: array<string, mixed>, tags?: string[]}> */
    public function list(): array
    {
        $response = Http::withHeaders([
            'xi-api-key' => $this->apiKey,
        ])->get(self::BASE_URL.'/convai/agents');

        if ($response->failed()) {
            throw new \RuntimeException('Failed to fetch agents: '.$response->body());
        }

        return $response->json()['agents'] ?? [];
    }

    /** @return array<string, mixed> */
    public function get(string $agentId): array
    {
        $response = Http::withHeaders([
            'xi-api-key' => $this->apiKey,
        ])->get(self::BASE_URL."/convai/agents/{$agentId}");

        if ($response->failed()) {
            throw new \RuntimeException("Failed to fetch agent {$agentId}: ".$response->body());
        }

        return $response->json();
    }

    /**
     * @param  array{name: string, system_prompt?: string, first_message?: string, language?: string, llm_model?: string, llm_temperature?: float, llm_max_tokens?: int, tts_voice_id?: string, tts_model?: string, turn_sensitivity?: float, stt_provider?: string, tools?: array<int, array<string, mixed>>, built_in_tools?: array<string, mixed>, guardrails?: array<string, mixed>}  $data
     * @return array{agent_id: string}
     */
    public function create(array $data): array
    {
        $agent = [
            'prompt' => [
                'prompt' => $data['system_prompt'] ?? 'You are a helpful assistant.',
            ],
            'first_message' => $data['first_message'] ?? 'Hello! How can I help you?',
        ];

        if (isset($data['language'])) {
            $agent['language'] = $data['language'];
        }

        if (isset($data['llm_model'])) {
            $agent['llm'] = [
                'model_id' => $data['llm_model'],
                'temperature' => $data['llm_temperature'] ?? 0.7,
                'max_tokens' => $data['llm_max_tokens'] ?? 500,
            ];
        }

        if (isset($data['tts_voice_id']) || isset($data['tts_model'])) {
            $agent['tts'] = [];
            if (isset($data['tts_voice_id'])) {
                $agent['tts']['voice_id'] = $data['tts_voice_id'];
            }
            if (isset($data['tts_model'])) {
                $agent['tts']['model_id'] = $data['tts_model'];
            }
        }

        if (isset($data['turn_sensitivity'])) {
            $agent['conversation_turn_detection'] = [
                'sensitivity' => $data['turn_sensitivity'],
            ];
        }

        if (isset($data['stt_provider'])) {
            $agent['stt'] = [
                'provider' => $data['stt_provider'],
            ];
        }

        $prompt = array_merge($this->buildPromptTools($data), $this->buildKnowledgeBase($data));
        if ($prompt !== []) {
            $agent['prompt'] = array_merge($agent['prompt'], $prompt);
        }

        $payload = [
            'name' => $data['name'],
            'conversation_config' => [
                'agent' => $agent,
            ],
        ];

        $platformSettings = $this->buildPlatformSettings($data);
        if ($platformSettings !== []) {
            $payload['platform_settings'] = $platformSettings;
        }

        $response = Http::withHeaders([
            'xi-api-key' => $this->apiKey,
        ])->post(self::BASE_URL.'/convai/agents/create', $payload);

        if ($response->failed()) {
            throw new \RuntimeException('Failed to create agent: '.$response->body());
        }

        return $response->json();
    }

    /**
     * @param  array{name?: string, system_prompt?: string, first_message?: string, language?: string, llm_model?: string, llm_temperature?: float, llm_max_tokens?: int, tts_voice_id?: string, tts_model?: string, turn_sensitivity?: float, stt_provider?: string, tools?: array<int, array<string, mixed>>, built_in_tools?: array<string, mixed>, guardrails?: array<string, mixed>}  $data
     * @return array<string, mixed>
     */
    public function update(string $agentId, array $data): array
    {
        $payload = [];

        if (isset($data['name'])) {
            $payload['name'] = $data['name'];
        }

        $agent = [];

        if (isset($data['system_prompt'])) {
            $agent['prompt'] = [
                'prompt' => $data['system_prompt'],
            ];
        }

        if (isset($data['first_message'])) {
            $agent['first_message'] = $data['first_message'];
        }

        if (isset($data['language'])) {
            $agent['language'] = $data['language'];
        }

        if (isset($data['llm_model'])) {
            $llm = ['model_id' => $data['llm_model']];
            if (isset($data['llm_temperature'])) {
                $llm['temperature'] = $data['llm_temperature'];
            }
            if (isset($data['llm_max_tokens'])) {
                $llm['max_tokens'] = $data['llm_max_tokens'];
            }
            $agent['llm'] = $llm;
        }

        if (isset($data['tts_voice_id']) || isset($data['tts_model'])) {
            $tts = [];
            if (isset($data['tts_voice_id'])) {
                $tts['voice_id'] = $data['tts_voice_id'];
            }
            if (isset($data['tts_model'])) {
                $tts['model_id'] = $data['tts_model'];
            }
            $agent['tts'] = $tts;
        }

        if (isset($data['turn_sensitivity'])) {
            $agent['conversation_turn_detection'] = [
                'sensitivity' => $data['turn_sensitivity'],
            ];
        }

        if (isset($data['stt_provider'])) {
            $agent['stt'] = [
                'provider' => $data['stt_provider'],
            ];
        }

        $prompt = array_merge($this->buildPromptTools($data), $this->buildKnowledgeBase($data));
        if ($prompt !== []) {
            $agent['prompt'] = array_merge($agent['prompt'] ?? [], $prompt);
        }

        if (! empty($agent)) {
            $payload['conversation_config'] = [
                'agent' => $agent,
            ];
        }

        $platformSettings = $this->buildPlatformSettings($data);
        if ($platformSettings !== []) {
            $payload['platform_settings'] = $platformSettings;
        }

        $response = Http::withHeaders([
            'xi-api-key' => $this->apiKey,
        ])->patch(self::BASE_URL."/convai/agents/{$agentId}", $payload);

        if ($response->failed()) {
            throw new \RuntimeException("Failed to update agent {$agentId}: ".$response->body());
        }

        return $response->json();
    }

    public function delete(string $agentId): void
    {
        $response = Http::withHeaders([
            'xi-api-key' => $this->apiKey,
        ])->delete(self::BASE_URL."/convai/agents/{$agentId}");

        if ($response->failed()) {
            throw new \RuntimeException("Failed to delete agent {$agentId}: ".$response->body());
        }
    }

    /** @return array{signed_url?: string} */
    public function getSignedUrl(string $agentId): array
    {
        $response = Http::withHeaders([
            'xi-api-key' => $this->apiKey,
        ])->get(self::BASE_URL.'/convai/conversation/get-signed-url', [
            'agent_id' => $agentId,
        ]);

        if ($response->failed()) {
            throw new \RuntimeException("Failed to get signed URL for agent {$agentId}: ".$response->body());
        }

        return $response->json();
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function listKnowledgeBase(array $params = []): array
    {
        $response = Http::withHeaders([
            'xi-api-key' => $this->apiKey,
        ])->get(self::BASE_URL.'/convai/knowledge-base', $params);

        if ($response->failed()) {
            throw new \RuntimeException('Failed to list knowledge base: '.$response->body());
        }

        return $response->json();
    }

    /** @return array{id: string, name?: string} */
    public function createKnowledgeBaseFromFile(UploadedFile $file, ?string $name = null): array
    {
        $request = Http::withHeaders(['xi-api-key' => $this->apiKey])
            ->attach('file', file_get_contents($file->getRealPath()), $file->getClientOriginalName());

        if ($name !== null) {
            $request = $request->attach('name', $name);
        }

        $response = $request->post(self::BASE_URL.'/convai/knowledge-base/file');

        if ($response->failed()) {
            throw new \RuntimeException('Failed to upload knowledge base file: '.$response->body());
        }

        return $response->json();
    }

    /** @return array{id: string, name?: string} */
    public function createKnowledgeBaseFromUrl(string $url, ?string $name = null): array
    {
        $response = Http::withHeaders(['xi-api-key' => $this->apiKey])
            ->post(self::BASE_URL.'/convai/knowledge-base/url', array_filter([
                'url' => $url,
                'name' => $name,
            ], fn ($v) => $v !== null));

        if ($response->failed()) {
            throw new \RuntimeException('Failed to add knowledge base URL: '.$response->body());
        }

        return $response->json();
    }

    /** @return array{id: string, name?: string} */
    public function createKnowledgeBaseFromText(string $text, ?string $name = null): array
    {
        $response = Http::withHeaders(['xi-api-key' => $this->apiKey])
            ->post(self::BASE_URL.'/convai/knowledge-base/text', array_filter([
                'text' => $text,
                'name' => $name,
            ], fn ($v) => $v !== null));

        if ($response->failed()) {
            throw new \RuntimeException('Failed to add knowledge base text: '.$response->body());
        }

        return $response->json();
    }

    /**
     * Maps the `knowledge_base` selection and `rag_enabled` toggle onto
     * `conversation_config.agent.prompt.knowledge_base` / `.rag`.
     *
     * @param  array{knowledge_base?: array<int, array<string, mixed>>, rag_enabled?: bool}  $data
     * @return array<string, mixed>
     */
    private function buildKnowledgeBase(array $data): array
    {
        $prompt = [];

        if (! empty($data['knowledge_base'])) {
            $prompt['knowledge_base'] = array_values(array_map(fn (array $doc): array => array_filter([
                'type' => $doc['type'] ?? 'file',
                'id' => $doc['id'],
                'name' => $doc['name'] ?? null,
                'usage_mode' => 'auto',
            ], fn ($v) => $v !== null && $v !== ''), $data['knowledge_base']));

            if (! empty($data['rag_enabled'])) {
                $prompt['rag'] = ['enabled' => true];
            }
        }

        return $prompt;
    }

    /**
     * Maps the `tools` (webhook) and `built_in_tools` form data onto the
     * `conversation_config.agent.prompt` fields ElevenLabs expects.
     *
     * @param  array{tools?: array<int, array<string, mixed>>, built_in_tools?: array<string, mixed>}  $data
     * @return array<string, mixed>
     */
    private function buildPromptTools(array $data): array
    {
        $prompt = [];

        if (! empty($data['tools'])) {
            $prompt['tools'] = array_values(array_map(function (array $tool): array {
                $properties = [];
                $required = [];
                foreach ($tool['params'] ?? [] as $param) {
                    if (empty($param['name'])) {
                        continue;
                    }
                    $properties[$param['name']] = array_filter([
                        'type' => $param['type'] ?? 'string',
                        'description' => $param['description'] ?? null,
                    ], fn ($v) => $v !== null && $v !== '');
                    if (! empty($param['required'])) {
                        $required[] = $param['name'];
                    }
                }

                return array_filter([
                    'type' => 'webhook',
                    'name' => $tool['name'],
                    'description' => $tool['description'] ?? '',
                    'api_schema' => array_filter([
                        'url' => $tool['url'],
                        'method' => $tool['method'] ?? 'POST',
                        'request_body_schema' => $properties !== [] ? [
                            'type' => 'object',
                            'properties' => $properties,
                            'required' => $required,
                        ] : null,
                    ]),
                ], fn ($v) => $v !== null && $v !== '');
            }, $data['tools']));
        }

        if (! empty($data['built_in_tools'])) {
            $bt = $data['built_in_tools'];
            $builtIn = [];

            if (! empty($bt['end_call'])) {
                $builtIn['end_call'] = (object) [];
            }
            if (! empty($bt['language_detection'])) {
                $builtIn['language_detection'] = (object) [];
            }
            if (! empty($bt['voicemail_detection'])) {
                $builtIn['voicemail_detection'] = (object) [];
            }
            if (! empty($bt['transfer_to_number']) && ! empty($bt['transfer_number'])) {
                $builtIn['transfer_to_number'] = [
                    'transfers' => [[
                        'transfer_destination' => [
                            'type' => 'phone',
                            'phone_number' => $bt['transfer_number'],
                        ],
                        'condition' => 'User requests to speak with a human agent',
                    ]],
                ];
            }

            if ($builtIn !== []) {
                $prompt['built_in_tools'] = $builtIn;
            }
        }

        return $prompt;
    }

    /**
     * Maps the `guardrails` form data onto `platform_settings.guardrails`.
     *
     * @param  array{guardrails?: array<string, mixed>}  $data
     * @return array<string, mixed>
     */
    private function buildPlatformSettings(array $data): array
    {
        if (empty($data['guardrails'])) {
            return [];
        }

        $g = $data['guardrails'];
        $guardrails = ['version' => '1'];

        if (array_key_exists('focus', $g)) {
            $guardrails['focus'] = ['is_enabled' => (bool) $g['focus']];
        }

        if (array_key_exists('prompt_injection', $g)) {
            $guardrails['prompt_injection'] = ['is_enabled' => (bool) $g['prompt_injection']];
        }

        if (! empty($g['content'])) {
            $categoryConfig = [];
            foreach ($g['content'] as $category => $cfg) {
                if (empty($cfg['enabled'])) {
                    continue;
                }
                $categoryConfig[$category] = [
                    'is_enabled' => true,
                    'threshold' => $cfg['threshold'] ?? 0.3,
                ];
            }
            if ($categoryConfig !== []) {
                $guardrails['content'] = ['config' => $categoryConfig];
            }
        }

        return $guardrails !== ['version' => '1'] ? ['guardrails' => $guardrails] : [];
    }
}
