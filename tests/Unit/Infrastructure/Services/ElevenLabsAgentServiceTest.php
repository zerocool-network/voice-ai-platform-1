<?php

namespace Tests\Unit\Infrastructure\Services;

use App\Infrastructure\Services\ElevenLabsAgentService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ElevenLabsAgentServiceTest extends TestCase
{
    public function test_chat_throws_when_signed_url_request_fails(): void
    {
        Http::fake([
            'https://api.elevenlabs.io/v1/convai/conversation/get-signed-url*' => Http::response([
                'detail' => 'invalid_api_key',
            ], 401),
        ]);

        $service = new ElevenLabsAgentService('invalid-key', 'agent_test');

        $this->expectException(RequestException::class);

        $service->chat([['role' => 'user', 'content' => 'Hello']]);
    }

    public function test_chat_throws_when_signed_url_is_missing(): void
    {
        Http::fake([
            'https://api.elevenlabs.io/v1/convai/conversation/get-signed-url*' => Http::response([]),
        ]);

        $service = new ElevenLabsAgentService('test-key', 'agent_test');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to get signed URL from ElevenLabs');

        $service->chat([['role' => 'user', 'content' => 'Hello']]);
    }
}
