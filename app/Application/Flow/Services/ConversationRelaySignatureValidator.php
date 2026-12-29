<?php

namespace App\Application\Flow\Services;

use Twilio\Security\RequestValidator;

class ConversationRelaySignatureValidator
{
    public function isValid(?string $signature): bool
    {
        if (! is_string($signature) || trim($signature) === '') {
            return false;
        }

        $authToken = config('twilio.auth_token');

        if (! is_string($authToken) || $authToken === '') {
            return false;
        }

        return (new RequestValidator($authToken))->validate(
            $signature,
            ConversationRelayUrl::websocket(),
            [],
        );
    }
}
