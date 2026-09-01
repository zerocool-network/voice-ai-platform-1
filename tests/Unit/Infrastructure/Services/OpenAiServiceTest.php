<?php

namespace Tests\Unit\Infrastructure\Services;

use App\Infrastructure\Services\OpenAiService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OpenAiServiceTest extends TestCase
{
    public function test_chat_uses_hard_timeout_below_twilio_budget(): void
    {
        $capturedTimeout = null;
        Http::fake(function (Request $request, array $options) use (&$capturedTimeout) {
            $capturedTimeout = $options['timeout'] ?? null;

            return Http::response(['choices' => [['message' => ['content' => 'hello']]]], 200);
        });

        $service = new OpenAiService('sk-test', 'gpt-4o');
        $text = $service->chat([['role' => 'user', 'content' => 'hi']]);

        $this->assertSame('hello', $text);
        $this->assertNotNull($capturedTimeout);
        $this->assertLessThanOrEqual(10.0, (float) $capturedTimeout, 'LLM timeout must stay well inside the 15s Twilio budget');
    }

    public function test_chat_timeout_thrown_as_connection_exception(): void
    {
        Http::fake(function () {
            throw new ConnectionException('cURL error 28: Operation timed out');
        });

        $service = new OpenAiService('sk-test', 'gpt-4o');

        $this->expectException(ConnectionException::class);
        $service->chat([['role' => 'user', 'content' => 'hi']]);
    }
}
