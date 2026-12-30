<?php

namespace Tests\Unit\Application\Flow;

use App\Application\Flow\Services\ConversationRelaySignatureValidator;
use Tests\TestCase;
use Twilio\Security\RequestValidator;

class ConversationRelaySignatureValidatorTest extends TestCase
{
    public function test_missing_signature_is_rejected(): void
    {
        config([
            'twilio.auth_token' => 'test-auth-token',
            'twilio.relay_url' => 'wss://voice-ai-platform.test/twilio/relay',
        ]);

        $validator = new ConversationRelaySignatureValidator;

        $this->assertFalse($validator->isValid(null));
        $this->assertFalse($validator->isValid(''));
    }

    public function test_valid_signature_for_public_relay_url_is_accepted(): void
    {
        config([
            'twilio.auth_token' => 'test-auth-token',
            'twilio.relay_url' => 'wss://voice-ai-platform.test/twilio/relay',
        ]);

        $signature = (new RequestValidator('test-auth-token'))
            ->computeSignature('wss://voice-ai-platform.test/twilio/relay');

        $validator = new ConversationRelaySignatureValidator;

        $this->assertTrue($validator->isValid($signature));
    }

    public function test_signature_for_a_different_url_is_rejected(): void
    {
        config([
            'twilio.auth_token' => 'test-auth-token',
            'twilio.relay_url' => 'wss://voice-ai-platform.test/twilio/relay',
        ]);

        $signature = (new RequestValidator('test-auth-token'))
            ->computeSignature('wss://evil.example/twilio/relay');

        $validator = new ConversationRelaySignatureValidator;

        $this->assertFalse($validator->isValid($signature));
    }
}
