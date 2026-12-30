# Proposal

## Why

The visual IVR builder and the live call runtime do not execute the same graph, and the `voice_agent` node does not start an ElevenLabs agent. The platform needs a call-flow architect with one graph, real tools, server-side validation, faithful simulation, and a verifiable voice handoff.

## What Changes

- Unify the graph: canvas edges SHALL persist `next`, branches, digits, `goto`, and `start_step`.
- Validate the graph in domain and on the server before a flow can be activated or test-called.
- Simulate the same graph Twilio executes, including digits, branches, and mocked tools.
- Make `memory`, `analyze`, and integration tools complete or fail observably, without silently hanging up.
- Replace the local ConversationRelay brain with a handoff to a selected ElevenLabs agent through the official Register Call contract, after capturing real TwiML.
- Close verified security gaps: ConversationRelay WebSocket signature, webhook allowlist, secrets kept out of query strings.
- **BREAKING**: a `voice_agent` step without an ElevenLabs `agent_id` is no longer valid.

## Capabilities

### New Capabilities

- `ivr/architect`: call-flow architect contract covering node catalog, tools, validation, simulation, and voice handoff.

### Modified Capabilities

- `ivr/flow-graph`: the canvas becomes a view of the persisted graph; valid edges survive save.
- `ivr/call-runtime`: each step continues or ends according to the graph; `memory` and `analyze` stop being silent dead ends.
- `ivr/voice-session`: `voice_agent` connects the call to an ElevenLabs agent; ConversationRelay is no longer the brain.
- `ivr/flow-tools`: tools run with tenant configuration, spoken errors, and allowed destinations.
- `ivr/flow-validation`: server validation is authoritative and accepts real IVR terminals.
- `ivr/flow-simulation`: simulation follows goto, digits, evaluated conditions, and mocked tools.
- `ivr/telephony-security`: HTTP and voice sockets reject unsigned origins; secrets do not travel in URLs.

## Impact

Affected code: `resources/js/Components/FlowBuilder/*`, `app/Domain/Flow/*`, `app/Application/Flow/Services/FlowExecutor.php`, `app/Http/Controllers/Twilio/WebhookController.php`, `app/Services/FlowSimulator.php`, `app/Services/ConversationMemoryService.php`, `app/Console/Commands/ServeTwilioConversationRelay.php`, `media-stream-worker/`, `app/Infrastructure/Services/ElevenLabs/ElevenLabsAgentApiService.php`.

External systems: Twilio Voice TwiML, ConversationRelay, Conversation Memory, ElevenLabs `POST /v1/convai/twilio/register-call`.

Out of scope: rewriting production Aron/NORA prompts, importing numbers into ElevenLabs native telephony, adopting Twilio Studio/Flex, and changing Composer/NPM dependencies.
