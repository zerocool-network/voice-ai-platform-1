# Spec Delta

## REMOVED Requirements

### Requirement: Voice agent uses ConversationRelay
**Reason**: ConversationRelay currently starts a local chat loop and does not run an ElevenLabs agent.
**Migration**: Use requirement "Voice agent uses ElevenLabs Register Call".

### Requirement: Relay turns use a generic chat model
**Reason**: Caller turns on a voice-agent step must be handled by the selected ElevenLabs agent.
**Migration**: Use requirement "Voice agent turns run on the ElevenLabs agent".

### Requirement: Media stream worker is unused by Laravel
**Reason**: The unused worker is not the chosen production handoff path for this change.
**Migration**: Keep the worker off the live call path until a later change specifies Media Streams.

## ADDED Requirements

### Requirement: Voice agent uses ElevenLabs Register Call
A `voice_agent` step SHALL connect the live call to the ElevenLabs agent identified by the step `agent_id`, using the tenant ElevenLabs API key. The runtime SHALL call ElevenLabs Register Call and SHALL return the TwiML from that response without inventing verbs. ConversationRelay SHALL NOT be used as the agent brain.

#### Scenario: Voice agent returns Register Call TwiML
- **WHEN** a `voice_agent` step with a valid tenant `agent_id` is executed
- **THEN** the runtime requests Register Call for that agent and returns the TwiML supplied by ElevenLabs

### Requirement: Voice agent turns run on the ElevenLabs agent
The live voice-agent session SHALL be conducted by the selected ElevenLabs agent, including that agent's tools and prompt. The local ConversationRelay chat loop SHALL NOT answer caller prompts for a `voice_agent` step.

#### Scenario: Caller speech is handled by the ElevenLabs agent
- **WHEN** a caller speaks during a `voice_agent` step
- **THEN** the turn is handled by the ElevenLabs agent session, not by the application chat service

### Requirement: Production runtime does not use the media worker
Until a later change specifies Media Streams, the live Laravel runtime SHALL NOT emit `<Stream>` or `<Connect><Stream>` toward the media-stream worker.

#### Scenario: Voice agent does not emit Stream
- **WHEN** a `voice_agent` step is executed by the Laravel runtime
- **THEN** the TwiML does not contain a Media Stream toward the media worker

### Requirement: Register Call fixture before implementation
The system SHALL NOT ship the Register Call handoff until a sanitized TwiML fixture from a non-production Register Call response is stored in tests and the runtime assertions match that fixture.

#### Scenario: Handoff tests use captured TwiML
- **WHEN** the voice-agent feature tests run
- **THEN** they assert against the captured Register Call TwiML fixture rather than guessed XML
