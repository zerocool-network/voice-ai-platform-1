# ADR: voice_agent hands off through ElevenLabs Register Call

- **Status:** Accepted
- **Date:** 2026-12-29
- **Context:** `voice_agent` previously emitted Twilio ConversationRelay to a local handler that calls a generic chat service. ElevenLabs documents Register Call (`POST /v1/convai/twilio/register-call`) for custom Twilio logic before an agent. Native Twilio import would bypass this platform IVR. The in-repo media-stream worker is unused by Laravel. A captured non-production fixture returned `Connect`/`Stream` toward ElevenLabs with no resume to `/twilio/step`.

## Decision

1. A `voice_agent` step requires a tenant ElevenLabs `agent_id`.
2. The runtime calls Register Call and returns the vendor TwiML.
3. Implementation waits for a captured non-production TwiML fixture; guessed Connect/Stream XML is forbidden.
4. ConversationRelay is not the agent brain. Human transfer stays outside Register Call, which ElevenLabs documents as transfer-unsupported.

## Consequences

- Agents, tools, procedures, and tests stay in ElevenLabs.
- IVR menus stay in this platform.
- If captured TwiML cannot resume `/twilio/step`, `voice_agent` is a terminal conversational session.
