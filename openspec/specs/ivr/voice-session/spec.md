# ivr/voice-session

## Purpose

Describe how a `voice_agent` step currently starts a spoken AI session on a live Twilio call.

## Requirements

### Requirement: Voice agent uses ConversationRelay
A `voice_agent` step SHALL emit `<Connect><ConversationRelay>` pointing at the configured relay WebSocket, with a welcome greeting, TTS provider, and language. The step SHALL pass `systemPrompt`, `language`, and `callSid` as ConversationRelay parameters.

#### Scenario: Voice agent TwiML contains ConversationRelay
- **WHEN** a `voice_agent` step is executed
- **THEN** the TwiML contains `ConversationRelay` and a websocket URL for the relay

### Requirement: Relay turns use a generic chat model
The ConversationRelay handler SHALL keep session history in process memory and SHALL answer each completed prompt by calling the application chat service. It SHALL NOT start an ElevenLabs Conversational AI agent session.

#### Scenario: Prompt is answered by the local chat service
- **WHEN** Twilio sends a ConversationRelay `prompt` with `last=true`
- **THEN** the handler returns a `text` message produced by the chat service

### Requirement: Media stream worker is unused by Laravel
The repository contains a media-stream worker that can bridge Twilio Media Streams to ElevenLabs ConvAI. Laravel call runtime SHALL be considered disconnected from that worker until production code emits `<Stream>` or `<Connect><Stream>` using `twilio.media_worker_url`.

#### Scenario: Voice agent does not emit Stream
- **WHEN** a `voice_agent` step is executed by the Laravel runtime
- **THEN** the TwiML does not contain a Media Stream toward the media worker
