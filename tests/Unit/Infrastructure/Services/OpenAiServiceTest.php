<?php

namespace Tests\Unit\Infrastructure\Services;

use App\Infrastructure\Services\OpenAiService;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OpenAiServiceTest extends TestCase
{
    public function test_chat_returns_content_on_success(): void
    {
        Http::fake([
            'https://zen.test/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => 'Hello from model']]],
            ]),
        ]);

        $service = new OpenAiService('key', 'model', 'https://zen.test');

        $this->assertSame('Hello from model', $service->chat([['role' => 'user', 'content' => 'hi']]));
    }

    public function test_chat_retries_on_transient_errors(): void
    {
        Http::fake([
            'https://zen.test/chat/completions' => Http::sequence()
                ->push(['error' => 'upstream'], 503)
                ->push(['choices' => [['message' => ['content' => 'Recovered']]]]),
        ]);

        $service = new OpenAiService('key', 'model', 'https://zen.test');

        $this->assertSame('Recovered', $service->chat([['role' => 'user', 'content' => 'hi']]));
    }

    public function test_chat_stays_inside_the_time_a_call_can_wait(): void
    {
        config(['flow.ai_timeout' => 2]);
        $timeouts = [];
        Http::fake(function (Request $request, array $options) use (&$timeouts) {
            $timeouts[] = $options['timeout'];

            return Http::response(['error' => 'upstream'], 503);
        });
        $startedAt = microtime(true);

        try {
            (new OpenAiService('key', 'model', 'https://zen.test'))->chat([['role' => 'user', 'content' => 'hi']]);
            $this->fail('The upstream error must reach the caller.');
        } catch (RequestException) {
            $this->assertLessThan(2, microtime(true) - $startedAt);
        }

        $this->assertLessThanOrEqual(2, array_sum($timeouts));
        $this->assertCount(2, $timeouts);
    }

    public function test_chat_throws_when_retries_exhausted(): void
    {
        Http::fake([
            'https://zen.test/chat/completions' => Http::sequence()
                ->push(['error' => 'upstream'], 503)
                ->push(['error' => 'upstream'], 503)
                ->push(['error' => 'upstream'], 503),
        ]);

        $service = new OpenAiService('key', 'model', 'https://zen.test');

        $this->expectException(RequestException::class);

        $service->chat([['role' => 'user', 'content' => 'hi']]);
    }
}
