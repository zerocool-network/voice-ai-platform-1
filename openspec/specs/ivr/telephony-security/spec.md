# ivr/telephony-security

## Purpose

Describe how Twilio HTTP webhooks and realtime voice sockets are authenticated today.

## Requirements

### Requirement: HTTP Twilio webhooks require a valid signature
Inbound, step, status, gather, recording, and consent Twilio HTTP routes SHALL reject requests that lack `X-Twilio-Signature` or whose signature does not match the public webhook URL and POST body.

#### Scenario: Missing signature is rejected
- **WHEN** a Twilio HTTP webhook arrives without `X-Twilio-Signature`
- **THEN** the request is rejected with HTTP 403

### Requirement: ConversationRelay socket does not validate Twilio
The ConversationRelay WebSocket server SHALL accept a connection and process JSON messages. The current server does not read or validate `X-Twilio-Signature` on the handshake.

#### Scenario: Relay accepts a socket without checking the Twilio signature
- **WHEN** a WebSocket client connects to the relay listener
- **THEN** the server proceeds to read messages without a signature check

### Requirement: Media worker accepts credentials on the query string
The media-stream worker SHALL read `elevenlabs_api_key` from the WebSocket URL query string when the process environment key is empty. No Twilio signature check is present in the worker connection handler.

#### Scenario: Worker can take an API key from the URL
- **WHEN** a client connects with `elevenlabs_api_key` on the query string and the environment key is empty
- **THEN** the worker uses that query value as the ElevenLabs API key
