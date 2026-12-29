<?php

namespace App\Domain\Voice\Services;

interface VoiceAgentGateway
{
    public function registerCall(string $agentId, string $from, string $to, string $direction): string;
}
