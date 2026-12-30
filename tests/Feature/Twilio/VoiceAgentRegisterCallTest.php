<?php

namespace Tests\Feature\Twilio;

use App\Domain\Voice\Services\VoiceAgentGateway;
use App\Http\Middleware\ValidateTwilioRequest;
use Database\Factories\FlowModelFactory;
use Database\Factories\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoiceAgentRegisterCallTest extends TestCase
{
    use RefreshDatabase;

    private string $fixture;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateTwilioRequest::class);
        $this->fixture = (string) file_get_contents(base_path('tests/fixtures/elevenlabs/register-call.twiml.xml'));
    }

    public function test_inbound_voice_agent_returns_register_call_fixture(): void
    {
        $tenant = TenantFactory::new()->create();
        FlowModelFactory::new()
            ->withPhone('+14159309192')
            ->create([
                'tenant_id' => $tenant->id,
                'config' => [
                    'start_step' => 'agent',
                    'steps' => [
                        'agent' => [
                            'id' => 'agent',
                            'type' => 'voice_agent',
                            'config' => ['agent_id' => 'agent_test_123'],
                            'next' => null,
                        ],
                    ],
                ],
            ]);

        $this->app->instance(VoiceAgentGateway::class, new class($this->fixture) implements VoiceAgentGateway
        {
            public int $calls = 0;

            public function __construct(private readonly string $twiml) {}

            public function registerCall(string $agentId, string $from, string $to, string $direction): string
            {
                $this->calls++;
                TestCase::assertSame('agent_test_123', $agentId);
                TestCase::assertSame('+15551234567', $from);
                TestCase::assertSame('+14159309192', $to);
                TestCase::assertSame('inbound', $direction);

                return $this->twiml;
            }
        });

        $response = $this->post('/twilio/inbound', [
            'CallSid' => 'CA'.str_repeat('c', 32),
            'From' => '+15551234567',
            'To' => '+14159309192',
        ]);

        $response->assertOk();
        $this->assertSame(trim($this->fixture), trim($response->getContent()));
        $this->assertStringNotContainsString('ConversationRelay', $response->getContent());
        $this->assertStringNotContainsString('/twilio/relay', $response->getContent());
        $this->assertStringNotContainsString('media-stream', $response->getContent());
    }

    public function test_missing_agent_id_does_not_call_gateway_or_emit_conversation_relay(): void
    {
        $tenant = TenantFactory::new()->create();
        FlowModelFactory::new()
            ->withPhone('+14159309193')
            ->create([
                'tenant_id' => $tenant->id,
                'config' => [
                    'start_step' => 'agent',
                    'steps' => [
                        'agent' => [
                            'id' => 'agent',
                            'type' => 'voice_agent',
                            'config' => ['agent_id' => ''],
                            'next' => null,
                        ],
                    ],
                ],
            ]);

        $gateway = new class implements VoiceAgentGateway
        {
            public int $calls = 0;

            public function registerCall(string $agentId, string $from, string $to, string $direction): string
            {
                $this->calls++;

                return '<Response/>';
            }
        };
        $this->app->instance(VoiceAgentGateway::class, $gateway);

        $response = $this->post('/twilio/inbound', [
            'CallSid' => 'CA'.str_repeat('d', 32),
            'From' => '+15551234567',
            'To' => '+14159309193',
        ]);

        $response->assertOk();
        $this->assertSame(0, $gateway->calls);
        $this->assertStringNotContainsString('ConversationRelay', $response->getContent());
        $this->assertStringContainsString('<Hangup', $response->getContent());
    }

    public function test_step_voice_agent_returns_register_call_fixture(): void
    {
        $tenant = TenantFactory::new()->create();
        FlowModelFactory::new()
            ->withPhone('+14159309194')
            ->create([
                'tenant_id' => $tenant->id,
                'config' => [
                    'start_step' => 'greeting',
                    'steps' => [
                        'greeting' => [
                            'id' => 'greeting',
                            'type' => 'say',
                            'config' => ['text' => 'Connecting'],
                            'next' => 'agent',
                        ],
                        'agent' => [
                            'id' => 'agent',
                            'type' => 'voice_agent',
                            'config' => ['agent_id' => 'agent_test_123'],
                            'next' => null,
                        ],
                    ],
                ],
            ]);

        $this->app->instance(VoiceAgentGateway::class, new class($this->fixture) implements VoiceAgentGateway
        {
            public function __construct(private readonly string $twiml) {}

            public function registerCall(string $agentId, string $from, string $to, string $direction): string
            {
                TestCase::assertSame('agent_test_123', $agentId);

                return $this->twiml;
            }
        });

        $callSid = 'CA'.str_repeat('e', 32);

        $this->post('/twilio/inbound', [
            'CallSid' => $callSid,
            'From' => '+15551234567',
            'To' => '+14159309194',
        ])->assertOk();

        $response = $this->post('/twilio/step', [
            'CallSid' => $callSid,
            'From' => '+15551234567',
            'To' => '+14159309194',
        ]);

        $response->assertOk();
        $this->assertSame(trim($this->fixture), trim($response->getContent()));
        $this->assertStringNotContainsString('ConversationRelay', $response->getContent());
        $this->assertStringNotContainsString('media-stream', $response->getContent());
    }
}
