<?php

namespace Tests\Feature\Application\Flow;

use App\Application\Flow\Services\ConversationRelayUrl;
use App\Application\Flow\Services\TwilioSignedConversationRelayServer;
use Tests\TestCase;
use Twilio\Security\RequestValidator;

class ConversationRelayHandshakeTest extends TestCase
{
    public function test_unsigned_handshake_is_rejected_before_a_relay_session(): void
    {
        config([
            'twilio.auth_token' => 'test-auth-token',
            'twilio.relay_url' => 'wss://voice-ai-platform.test/twilio/relay',
        ]);

        $port = $this->freePort();
        $server = new TwilioSignedConversationRelayServer(['port' => $port]);

        $pid = pcntl_fork();
        $this->assertNotSame(-1, $pid);

        if ($pid === 0) {
            $server->accept();
            try {
                $server->receive();
            } catch (\Throwable) {
            }
            exit(0);
        }

        usleep(150000);

        $statusLine = $this->handshakeStatus($port, null);

        posix_kill($pid, SIGTERM);
        pcntl_waitpid($pid, $status);

        $this->assertStringContainsString('403', $statusLine);
        $this->assertStringNotContainsString('101', $statusLine);
        $this->assertSame('wss://voice-ai-platform.test/twilio/relay', ConversationRelayUrl::websocket());
    }

    public function test_signed_handshake_is_accepted(): void
    {
        config([
            'twilio.auth_token' => 'test-auth-token',
            'twilio.relay_url' => 'wss://voice-ai-platform.test/twilio/relay',
        ]);

        $port = $this->freePort();
        $server = new TwilioSignedConversationRelayServer(['port' => $port]);
        $signature = (new RequestValidator('test-auth-token'))
            ->computeSignature(ConversationRelayUrl::websocket());

        $pid = pcntl_fork();
        $this->assertNotSame(-1, $pid);

        if ($pid === 0) {
            $server->accept();
            try {
                $server->receive();
            } catch (\Throwable) {
            }
            exit(0);
        }

        usleep(150000);

        $statusLine = $this->handshakeStatus($port, $signature);

        posix_kill($pid, SIGTERM);
        pcntl_waitpid($pid, $status);

        $this->assertStringContainsString('101', $statusLine);
    }

    private function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        $this->assertNotFalse($socket, $errstr);
        $name = stream_socket_get_name($socket, false);
        fclose($socket);

        return (int) substr((string) strrchr((string) $name, ':'), 1);
    }

    private function handshakeStatus(int $port, ?string $signature): string
    {
        $socket = stream_socket_client("tcp://127.0.0.1:{$port}", $errno, $errstr, 2);
        $this->assertNotFalse($socket, $errstr);

        $headers = "GET /twilio/relay HTTP/1.1\r\n"
            ."Host: 127.0.0.1:{$port}\r\n"
            ."Upgrade: websocket\r\n"
            ."Connection: Upgrade\r\n"
            ."Sec-WebSocket-Key: dGhlIHNhbXBsZSBub25jZQ==\r\n"
            ."Sec-WebSocket-Version: 13\r\n";

        if ($signature !== null) {
            $headers .= "X-Twilio-Signature: {$signature}\r\n";
        }

        fwrite($socket, $headers."\r\n");
        $statusLine = (string) fgets($socket);
        fclose($socket);

        return $statusLine;
    }
}
