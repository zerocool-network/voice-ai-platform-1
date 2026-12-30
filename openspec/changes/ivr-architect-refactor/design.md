# Design

## Context

See `proposal.md` for motivation. Current behavior is recorded in `openspec/specs/ivr/*/spec.md`. Evidence was taken from the repository and from vendor docs retrieved on 2026-12-29.

Verified facts:

- Live inbound calls execute `FlowExecutor` through `WebhookController`. `ExecuteFlow` is referenced by unit tests, not by the Twilio webhook path.
- `FlowConfig` only checks that `start_step` exists in `steps`.
- Builder save is blocked by client validation; `FlowRequest` does not validate graph structure.
- `FlowExecutor::memoryStep` returns TwiML with no redirect after lookup.
- `ConversationMemoryService` reads `config('twilio.conversation_memory_store_id')`, and that key is absent from `config/twilio.php`.
- `voice_agent` emits ConversationRelay to a local handler that calls `AiServiceInterface::chat()`.
- Laravel never reads `twilio.media_worker_url` outside config.
- ElevenLabs documents Register Call for custom Twilio logic before an agent: `POST https://api.elevenlabs.io/v1/convai/twilio/register-call`. Transfers are not supported on that path. The response is TwiML whose exact verbs were not captured in this change.
- Twilio requires `X-Twilio-Signature` validation on ConversationRelay WebSocket handshakes. The current relay command does not perform that check.
- ElevenLabs workspace already has agents and a SIP number assigned to `Aron Entrantes`. That does not prove how this platform's Twilio numbers are routed; Twilio Docs MCP cannot read the account.

## Goals / Non-Goals

**Goals:**

- One graph model shared by canvas, validator, simulator, and runtime.
- Domain invariants for flow graphs, with adapters for Twilio and ElevenLabs.
- Voice-agent steps that start a real ElevenLabs agent session.
- Simulation and automated tests that fail when the graph, tools, or handoff contract break.

**Non-Goals:**

- Pixel-copying the ElevenLabs Architect UI.
- Moving production phone numbers off this platform onto ElevenLabs native import.
- Implementing Conversation Intelligence operators in the first runtime slice.
- Using the media-stream worker in production before its security defects are closed.

## Decisions

### ADR-001: The stored flow graph is the source of truth

**Decision:** Persist nodes and typed edges in flow config. The canvas renders that graph. Runtime, validator, and simulator read the same graph.

**Why:** Today `reactFlowToConfig` drops condition edges without `branchLabel`, `buildEdges` never draws `goto`, and digit edges are ignored on save. Three consumers already disagree.

**Alternatives:** Keep the canvas as source of truth and generate config on save. Rejected because the live call never sees the canvas.

### ADR-002: Domain owns graph invariants

**Decision:** Add a domain service that validates step types, edge targets, start step, terminals, and tool configuration. Controllers call that service. React validation becomes a projection of the same rules.

**Why:** `FlowConfig` currently accepts any step payload. Client-only checks can be bypassed by API or by test-call save.

**Alternatives:** Keep validation only in `useFlowValidation.js`. Rejected because inbound execution would still run invalid graphs.

### ADR-003: Classic IVR stays on Twilio TwiML

**Decision:** Keep `say`, `ask`/`gather`, `condition`, `goto`, `transfer`, tools, `memory`, and `hangup` on the existing webhook + TwiML loop.

**Why:** That path is implemented, covered by Twilio HTTP signature middleware, and matches Twilio Gather/Say semantics. ConversationRelay is not required for menu IVR.

**Alternatives:** Move the whole IVR into an ElevenLabs workflow. Rejected for this change because the product already stores tenant flows, versions, and Twilio numbers locally.

### ADR-004: voice_agent hands off through ElevenLabs Register Call

**Decision:** A `voice_agent` step SHALL require an ElevenLabs `agent_id` owned by the tenant. The runtime SHALL call Register Call and return the TwiML ElevenLabs provides. ConversationRelay remains only as a documented fallback if Register Call cannot be used, and that fallback MUST still validate the Twilio socket signature.

**Why:** ElevenLabs documents Register Call for "complex call flows that require custom Twilio logic before connecting to an agent". Native number import would bypass this platform's IVR. The local ConversationRelay handler does not run agent tools, procedures, or tests.

**Alternatives:**

- Media Streams worker already in the repo. Rejected as the first production path: Laravel does not emit Stream, the worker accepts API keys on the query string, and no Twilio signature check was found.
- Keep ConversationRelay and call a generic LLM. Rejected because it cannot execute the tenant's ElevenLabs agents.

**Unverified constraint:** the exact Register Call TwiML, including whether an `action` URL can resume `/twilio/step`, is not in the public API schema beyond "returns TwiML". Implementation SHALL capture a real TwiML sample in a non-production fixture before coding the handoff. Until that sample exists, the runtime SHALL treat `voice_agent` as a session that must end the conversational leg cleanly; it SHALL NOT invent Connect/Stream attributes.

Register Call does not support transfers. Human transfer stays an IVR `transfer` step or an ElevenLabs tool configured on the agent, not a property of Register Call.

### ADR-005: Simulation uses the runtime graph walker with mocked ports

**Decision:** Replace the stub walker with a domain simulator that follows the same next-step rules as the runtime, accepts a scenario (`digits`, `speech`, variables), and calls tool ports in mock mode.

**Why:** The current simulator always takes the first condition branch, ignores goto targets and digit options, and returns canned tool text. That cannot certify a flow.

**Alternatives:** Only use live Test Call. Rejected because Test Call places a real PSTN call and cannot assert branch coverage.

### ADR-006: Fail closed on telephony and tool egress

**Decision:** Reject unsigned ConversationRelay sockets. Deny webhook URLs that are not tenant-allowed HTTPS destinations. Never put provider API keys on WebSocket query strings.

**Why:** Those are verified gaps against Twilio's ConversationRelay onboarding docs and the media worker source.

## DDD boundaries

- **Flow:** `Flow`, `FlowConfig`, step/edge value objects, graph validator, next-step policy, simulator.
- **Call:** call aggregate, current step, context variables, completion.
- **Voice session:** port `VoiceAgentGateway` with an ElevenLabs Register Call adapter.
- **Tools:** ports for MCP, webhook, n8n, HubSpot, knowledge, memory. Infrastructure adapters own HTTP and credentials.
- **Telephony:** Twilio signature verification for HTTP and WebSocket; TwiML rendering stays in application services.

`ExecuteFlow` SHALL NOT become a second runtime. Either it is aligned to the same domain walker or it remains a test double with an explicit deprecation note. The live path stays `FlowExecutor` until a dedicated extraction task replaces it.

## Risks / Trade-offs

- [Register Call TwiML shape is unknown] → Capture fixture first; do not ship handoff on guessed XML.
- [Register Call cannot transfer] → Keep IVR `transfer` and agent-configured tools; document the limit in the node UI.
- [Existing saved flows may lose implicit canvas edges] → Migration reads stored `next`/branches/options/goto; it does not invent edges that were never persisted.
- [Client validation currently blocks save on false hangup errors] → Server rules replace the hangup-only terminal rule; transfer and completed voice sessions count as terminals.
- [Media worker left unused] → Keep the code, do not route production calls to it in this change.

## Migration Plan

1. Land domain graph + server validation without changing TwiML.
2. Fix canvas persistence so saved flows match the canvas.
3. Fix runtime continuity (`memory`, tool errors) with feature tests.
4. Replace simulator and add scenario fixtures.
5. Capture Register Call TwiML, then implement `voice_agent` handoff behind the existing step type.
6. Enforce socket signature and webhook allowlist.

Rollback: each slice is independently revertible. Voice handoff stays off until the TwiML fixture and feature tests pass. Existing ConversationRelay TwiML remains the fallback until ADR-004 is implemented.

## Open Questions

- What exact TwiML does Register Call return for this workspace, and can `/twilio/step` resume after the agent session? This blocks only the voice-session implementation task, not graph/validation/runtime continuity work.
- Live Twilio number webhook URLs were not inspected. Routing of production numbers is out of scope until an account-level Twilio read path exists.
