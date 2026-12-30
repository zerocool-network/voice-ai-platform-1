<?php

namespace App\Application\Flow\Services;

use WebSocket\ConnectionException;
use WebSocket\Server;

class TwilioSignedConversationRelayServer extends Server
{
    /**
     * @param  array<string, mixed>  $options
     */
    public function __construct(
        array $options = [],
        private readonly ConversationRelaySignatureValidator $signatureValidator = new ConversationRelaySignatureValidator,
    ) {
        parent::__construct($options);
    }

    protected function performHandshake(): void
    {
        $request = '';
        do {
            $buffer = stream_get_line($this->socket, 1024, "\r\n");
            $request .= $buffer."\n";
            $metadata = stream_get_meta_data($this->socket);
        } while (! feof($this->socket) && $metadata['unread_bytes'] > 0);

        if (! preg_match('/GET (.*) HTTP\//mUi', $request, $matches)) {
            $error = "No GET in request: {$request}";
            $this->logger->error($error);
            throw new ConnectionException($error);
        }

        $getUri = trim($matches[1]);
        $uriParts = parse_url($getUri);

        $this->request = explode("\n", $request);
        $this->request_path = $uriParts['path'] ?? '';

        $signature = $this->headerValue('X-Twilio-Signature');

        if (! $this->signatureValidator->isValid($signature)) {
            $this->write("HTTP/1.1 403 Forbidden\r\nConnection: close\r\nContent-Length: 0\r\n\r\n");
            throw new ConnectionException('Invalid Twilio signature');
        }

        if (! preg_match('#Sec-WebSocket-Key:\s(.*)$#mUi', $request, $matches)) {
            $error = "Client had no Key in upgrade request: {$request}";
            $this->logger->error($error);
            throw new ConnectionException($error);
        }

        $key = trim($matches[1]);
        $responseKey = base64_encode(pack('H*', sha1($key.'258EAFA5-E914-47DA-95CA-C5AB0DC85B11')));

        $header = "HTTP/1.1 101 Switching Protocols\r\n"
            ."Upgrade: websocket\r\n"
            ."Connection: Upgrade\r\n"
            ."Sec-WebSocket-Accept: $responseKey\r\n"
            ."\r\n";

        $this->write($header);
        $this->logger->debug("Handshake on {$getUri}");
    }

    private function headerValue(string $name): ?string
    {
        foreach ($this->request as $row) {
            if (! is_string($row) || ! str_contains($row, ':')) {
                continue;
            }

            [$headerName, $headerValue] = explode(':', $row, 2);

            if (strcasecmp(trim($headerName), $name) === 0) {
                return trim($headerValue);
            }
        }

        return null;
    }
}
