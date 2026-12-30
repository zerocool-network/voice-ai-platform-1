# ADR: IVR telephony and tool egress fail closed

- **Status:** Accepted
- **Date:** 2026-12-29
- **Context:** Twilio HTTP webhooks already validate `X-Twilio-Signature`. Twilio ConversationRelay docs require the same check on the WebSocket handshake. Unsigned relay sockets are now rejected before upgrade. Webhook steps use an HTTPS allowlist and deny private destinations. The media worker reads the ElevenLabs API key from process environment and ignores query-string keys.

## Decision

1. Reject unsigned ConversationRelay sockets.
2. Allow webhook steps only to tenant-approved HTTPS destinations; deny private and loopback targets.
3. Never accept provider API keys from WebSocket query strings.

## Consequences

- Local tunnels must present the public URL Twilio signed.
- Tenants must configure webhook destinations before those steps can run.
- The media worker remains off the production call path.
