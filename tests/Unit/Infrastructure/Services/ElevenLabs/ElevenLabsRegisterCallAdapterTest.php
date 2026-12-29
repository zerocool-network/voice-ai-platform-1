<?php

namespace Tests\Unit\Infrastructure\Services\ElevenLabs;

use App\Application\Flow\Services\VoiceAgentCallContext;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use App\Infrastructure\Services\ElevenLabs\ElevenLabsRegisterCallAdapter;
use Database\Factories\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ElevenLabsRegisterCallAdapterTest extends TestCase
{
    use RefreshDatabase;

    public function test_adapter_posts_register_call_and_returns_vendor_twiml(): void
    {
        $fixture = (string) file_get_contents(base_path('tests/fixtures/elevenlabs/register-call.twiml.xml'));

        Http::fake([
            'https://api.elevenlabs.io/v1/convai/twilio/register-call' => Http::response($fixture, 200, [
                'Content-Type' => 'application/xml',
            ]),
        ]);

        config(['elevenlabs.api_key' => 'env-fallback-key']);

        $adapter = new ElevenLabsRegisterCallAdapter(new VoiceAgentCallContext);
        $twiml = $adapter->registerCall('agent_test_123', '+15551234567', '+14159309192', 'inbound');

        $this->assertSame($fixture, $twiml);

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://api.elevenlabs.io/v1/convai/twilio/register-call'
                && $request->hasHeader('xi-api-key', 'env-fallback-key')
                && $request['agent_id'] === 'agent_test_123'
                && $request['from_number'] === '+15551234567'
                && $request['to_number'] === '+14159309192'
                && $request['direction'] === 'inbound';
        });
    }

    public function test_adapter_prefers_decrypted_tenant_api_key(): void
    {
        $fixture = (string) file_get_contents(base_path('tests/fixtures/elevenlabs/register-call.twiml.xml'));
        $tenant = TenantFactory::new()->create();
        $tenant->setElevenLabsApiKey('tenant-decrypted-key');
        $tenant->save();

        $stored = TenantModel::query()->find($tenant->id);
        $this->assertNotSame('tenant-decrypted-key', $stored?->settings['elevenlabs_api_key'] ?? null);

        Http::fake([
            'https://api.elevenlabs.io/v1/convai/twilio/register-call' => Http::response($fixture, 200, [
                'Content-Type' => 'application/xml',
            ]),
        ]);

        config(['elevenlabs.api_key' => 'env-fallback-key']);

        $context = new VoiceAgentCallContext;
        $context->tenantId = $tenant->id;

        $adapter = new ElevenLabsRegisterCallAdapter($context);
        $adapter->registerCall('agent_test_123', '+15551234567', '+14159309192', 'inbound');

        Http::assertSent(function ($request): bool {
            return $request->hasHeader('xi-api-key', 'tenant-decrypted-key');
        });
    }
}
