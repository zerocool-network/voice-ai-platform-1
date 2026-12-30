# Tasks

## 1. Evidence fixtures

- [x] 1.1 Add a PHPUnit test that fails while `memoryStep` returns TwiML without redirect when a successor exists
- [x] 1.2 Add a JS unit test that fails while a condition canvas edge without `branchLabel` is dropped on save
- [x] 1.3 Add a simulator test that fails while `goto` does not visit `config.target`
- [x] 1.4 Record that `config/twilio.php` has no `conversation_memory_store_id` and add the failing memory-config test

## 2. Domain graph

- [x] 2.1 Extend the domain step catalog so it matches every type the live Twilio executor handles
- [x] 2.2 Add a domain graph validator for start step, missing targets, unreachable nodes, and allowed terminals (`hangup`, `transfer`, completed `voice_agent`)
- [x] 2.3 Call the validator from web and API flow writes; reject invalid graphs with field errors
- [x] 2.4 Point builder validation at the same rules, including `start_step` rather than `nodes[0]`

## 3. Canvas persistence

- [x] 3.1 Persist condition connections from handle ids even when `branchLabel` is missing, then write the label
- [x] 3.2 Always render the else handle on condition nodes
- [x] 3.3 Draw and persist `goto` edges from `config.target`
- [x] 3.4 Make canvas digit connections write `config.options` without overwriting fallback `next`
- [x] 3.5 Persist an explicit start node control; stop using `nodes[0]` as start

## 4. Runtime continuity and tools

- [x] 4.1 Make `memory` store traits when a profile exists, then redirect when `next` is set; if memory is unconfigured, speak a localized error and continue
- [x] 4.2 Add `twilio.conversation_memory_store_id` to config from environment; do not hardcode a store id
- [x] 4.3 Keep `analyze` as an explicit no-op pass-through until Conversation Intelligence is specified; tests SHALL assert the pass-through
- [x] 4.4 Enforce HTTPS allowlist / deny private destinations on `webhook` steps
- [x] 4.5 Ensure every continuing step redirects; every terminal step ends or transfers

## 5. Simulation

- [x] 5.1 Implement a scenario simulator that follows goto, digits, and evaluated conditions
- [x] 5.2 Mock tool ports in simulation; never call live MCP, webhook, n8n, HubSpot, or ElevenLabs
- [x] 5.3 Expose scenario input on `/flows/{flow}/simulate` and show the walked path in the builder
- [x] 5.4 Add feature tests for at least: digit menu, failed condition else, goto loop, mocked MCP success, mocked MCP failure

## 6. Voice session spike and handoff

- [x] 6.1 Capture a non-production Register Call TwiML fixture for a tenant agent; store the sanitized XML in tests
- [x] 6.2 Add `VoiceAgentGateway` and an ElevenLabs Register Call adapter using the tenant API key and step `agent_id`
- [x] 6.3 Change `voice_agent` TwiML to the captured Register Call contract; reject steps without `agent_id`
- [x] 6.4 If the captured TwiML can resume the IVR, wire that continuation to `/twilio/step`; if it cannot, mark the step terminal and document it in the builder
- [x] 6.5 Keep ConversationRelay only as unused fallback until its socket signature validation exists

## 7. Telephony security

- [x] 7.1 Validate `X-Twilio-Signature` on ConversationRelay handshake before accepting messages
- [x] 7.2 Stop the media worker from reading API keys from query strings if that worker is started
- [x] 7.3 Add tests for unsigned relay handshake rejection and webhook SSRF denial

## 8. Verification gate

- [x] 8.1 Run `php artisan test --compact` on Flow, Twilio, simulator, and builder-save tests
- [x] 8.2 Run `vendor/bin/pint --dirty --format agent`
- [x] 8.3 Run `openspec validate ivr-architect-refactor`
- [x] 8.4 Do not mark the change complete until graph, simulation, runtime continuity, and the Register Call fixture tests pass

## 9. Runtime gaps found after the gate

- [x] 9.1 Store ask/gather answers under `config.variable` in live calls and clear them on silence
- [x] 9.2 Use the decrypted tenant key in `ElevenLabsAgentController`; encrypt it on settings save and migrate plaintext keys
- [x] 9.3 Rebuild `media-stream-worker/dist` without the query-string API key
- [x] 9.4 Full PHPUnit suite and PHPStan on `app` with no failures
