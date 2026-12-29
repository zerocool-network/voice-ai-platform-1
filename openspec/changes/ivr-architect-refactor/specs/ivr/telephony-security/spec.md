# Spec Delta

## REMOVED Requirements

### Requirement: ConversationRelay socket does not validate Twilio
**Reason**: Twilio requires handshake signature validation on ConversationRelay sockets.
**Migration**: Use requirement "ConversationRelay socket validates Twilio signatures".

### Requirement: Media worker accepts credentials on the query string
**Reason**: Query-string API keys leak through logs and URLs.
**Migration**: Use requirement "Media worker reads credentials from the server".

## ADDED Requirements

### Requirement: ConversationRelay socket validates Twilio signatures
The ConversationRelay WebSocket server SHALL reject a handshake that lacks a valid `X-Twilio-Signature` for the public relay URL. Invalid sockets SHALL NOT receive prompt handling.

#### Scenario: Unsigned relay handshake is rejected
- **WHEN** a WebSocket client connects to the relay listener without a valid Twilio signature
- **THEN** the server closes the connection and does not start a relay session

### Requirement: Media worker reads credentials from the server
If the media-stream worker is started, it SHALL read the ElevenLabs API key from process environment or a server-side secret store. It SHALL ignore `elevenlabs_api_key` query parameters.

#### Scenario: Query-string API key is ignored
- **WHEN** a client connects with `elevenlabs_api_key` on the query string
- **THEN** the worker does not use that query value as a credential
