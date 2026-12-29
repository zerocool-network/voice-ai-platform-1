<?php

namespace App\Infrastructure\Services\ElevenLabs;

use App\Application\Flow\Services\VoiceAgentCallContext;
use App\Domain\Voice\Services\VoiceAgentGateway;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use Illuminate\Support\Facades\Http;

class ElevenLabsRegisterCallAdapter implements VoiceAgentGateway
{
    private const REGISTER_CALL_URL = 'https://api.elevenlabs.io/v1/convai/twilio/register-call';

    public function __construct(
        private readonly VoiceAgentCallContext $context,
    ) {}

    public function registerCall(string $agentId, string $from, string $to, string $direction): string
    {
        $apiKey = $this->resolveApiKey();

        if ($apiKey === '') {
            throw new \RuntimeException('ElevenLabs API key is not configured.');
        }

        $response = Http::timeout(10)
            ->connectTimeout(5)
            ->withHeaders([
                'xi-api-key' => $apiKey,
                'Accept' => 'application/xml',
            ])
            ->asJson()
            ->post(self::REGISTER_CALL_URL, [
                'agent_id' => $agentId,
                'from_number' => $from,
                'to_number' => $to,
                'direction' => $direction,
            ]);

        if ($response->failed()) {
            throw new \RuntimeException('ElevenLabs Register Call failed.');
        }

        $twiml = $response->body();

        if (trim($twiml) === '' || ! str_contains($twiml, '<Response')) {
            throw new \RuntimeException('ElevenLabs Register Call did not return TwiML.');
        }

        return $twiml;
    }

    private function resolveApiKey(): string
    {
        $tenantId = $this->context->tenantId;

        if (is_string($tenantId) && $tenantId !== '') {
            $tenant = TenantModel::query()->find($tenantId);
            $tenantKey = $tenant?->elevenlabs_api_key;

            if (is_string($tenantKey) && $tenantKey !== '') {
                return $tenantKey;
            }
        }

        $fallback = config('elevenlabs.api_key');

        return is_string($fallback) ? $fallback : '';
    }
}
