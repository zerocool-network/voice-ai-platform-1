<?php

namespace Tests\Feature\Twilio;

use App\Application\Flow\Services\FlowExecutor;
use App\Domain\Call\Entities\Call;
use App\Domain\Call\ValueObjects\CallSid;
use App\Domain\Call\ValueObjects\PhoneNumber;
use App\Domain\Flow\Entities\Flow;
use App\Domain\Flow\ValueObjects\FlowConfig;
use App\Domain\Voice\Services\VoiceAgentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class VoiceAgentTwimlTest extends TestCase
{
    use RefreshDatabase;

    public function test_twilio_step_route_is_named(): void
    {
        $this->assertTrue(Route::has('twilio.step'));
    }

    public function test_voice_agent_returns_register_call_twiml(): void
    {
        $fixture = (string) file_get_contents(base_path('tests/fixtures/elevenlabs/register-call.twiml.xml'));

        $this->app->instance(VoiceAgentGateway::class, new class($fixture) implements VoiceAgentGateway
        {
            public function __construct(private readonly string $twiml) {}

            public function registerCall(string $agentId, string $from, string $to, string $direction): string
            {
                TestCase::assertSame('agent_test_123', $agentId);
                TestCase::assertSame('+15550001111', $from);
                TestCase::assertSame('+15551234567', $to);
                TestCase::assertSame('inbound', $direction);

                return $this->twiml;
            }
        });

        $flow = new Flow(
            id: 'flow-1',
            tenantId: 'tenant-1',
            name: 'Agent Flow',
            description: null,
            phoneNumber: '+15551234567',
            config: FlowConfig::fromArray([
                'start_step' => 'agent',
                'steps' => [
                    'agent' => [
                        'id' => 'agent',
                        'type' => 'voice_agent',
                        'config' => [
                            'agent_id' => 'agent_test_123',
                            'welcome_greeting' => 'Hi there',
                            'system_prompt' => 'You are Nora.',
                            'voice' => '21m00Tcm4TlvDq8ikWAM',
                            'tts_provider' => 'elevenlabs',
                        ],
                        'next' => null,
                    ],
                ],
            ]),
            language: 'es-ES',
        );

        $call = new Call(
            id: 'call-1',
            tenantId: 'tenant-1',
            flowId: 'flow-1',
            callSid: new CallSid('CA'.str_repeat('b', 32)),
            fromNumber: new PhoneNumber('+15550001111'),
            toNumber: new PhoneNumber('+15551234567'),
        );

        $xml = $this->app->make(FlowExecutor::class)->executeStepXml('agent', $flow, $call);

        $this->assertSame(trim($fixture), trim($xml));
        $this->assertStringContainsString('<Stream', $xml);
        $this->assertStringNotContainsString('ConversationRelay', $xml);
        $this->assertStringNotContainsString('/twilio/step', $xml);
        $this->assertStringNotContainsString('/twilio/relay', $xml);
    }

    public function test_voice_agent_without_agent_id_does_not_emit_conversation_relay(): void
    {
        $flow = new Flow(
            id: 'flow-1',
            tenantId: 'tenant-1',
            name: 'Agent Flow',
            description: null,
            phoneNumber: '+15551234567',
            config: FlowConfig::fromArray([
                'start_step' => 'agent',
                'steps' => [
                    'agent' => [
                        'id' => 'agent',
                        'type' => 'voice_agent',
                        'config' => [
                            'tts_provider' => 'elevenlabs',
                            'voice' => '   ',
                        ],
                        'next' => null,
                    ],
                ],
            ]),
            language: 'es-ES',
        );

        $xml = $this->app->make(FlowExecutor::class)->executeStepXml('agent', $flow);

        $this->assertStringContainsString('El agente de voz no está disponible. Adiós.', $xml);
        $this->assertStringContainsString('<Hangup', $xml);
        $this->assertStringNotContainsString('ConversationRelay', $xml);
    }
}
