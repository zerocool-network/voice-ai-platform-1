<?php

namespace App\Infrastructure\Services;

use App\Domain\Flow\Services\AiServiceInterface;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class OpenAiService implements AiServiceInterface
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model = 'gpt-4o',
        private readonly string $baseUrl = 'https://api.openai.com/v1',
    ) {}

    public function chat(array $messages, float $temperature = 0.7, int $maxTokens = 512): string
    {
        $attempts = 3;
        $deadline = microtime(true) + (int) config('flow.ai_timeout');

        while (true) {
            try {
                $response = Http::withToken($this->apiKey)
                    ->timeout(max(1, (int) floor($deadline - microtime(true))))
                    ->connectTimeout(3)
                    ->post($this->baseUrl.'/chat/completions', [
                        'model' => $this->model,
                        'messages' => $messages,
                        'temperature' => $temperature,
                        'max_tokens' => $maxTokens,
                    ])
                    ->throw()
                    ->json();

                return $response['choices'][0]['message']['content'] ?? '';
            } catch (RequestException $e) {
                if ($attempts <= 1 || $deadline - microtime(true) < 1.5 || ! in_array($e->response->status(), [429, 502, 503], true)) {
                    throw $e;
                }

                $attempts--;

                usleep(500_000);
            }
        }
    }
}
