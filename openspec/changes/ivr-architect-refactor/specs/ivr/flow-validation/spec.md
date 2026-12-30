# Spec Delta

## REMOVED Requirements

### Requirement: Browser validation uses the first canvas node
**Reason**: Reachability from `nodes[0]` and a hangup-only terminal rule reject valid IVR graphs.
**Migration**: Use requirement "Builder validation follows start_step and real terminals".

### Requirement: Server save does not validate the graph
**Reason**: Domain loading currently accepts graphs the runtime cannot execute safely.
**Migration**: Use requirement "Server save validates the graph".

### Requirement: Domain step catalog is incomplete
**Reason**: The live Twilio executor handles types missing from the domain enum.
**Migration**: Use requirement "Domain step catalog matches the live runtime".

## ADDED Requirements

### Requirement: Builder validation follows start_step and real terminals
The builder validator SHALL compute reachability from `start_step`. Allowed terminals SHALL include `hangup`, `transfer`, and a `voice_agent` session that cannot resume the IVR. Save SHALL be blocked when server-equivalent errors exist.

#### Scenario: Transfer terminal is accepted without hangup
- **WHEN** the canvas has nodes, no `hangup`, and a reachable `transfer` terminal
- **THEN** the builder does not report a missing-hangup error solely because hangup is absent

### Requirement: Server save validates the graph
Web and API flow writes SHALL reject a config that fails domain graph validation, including unknown step types, missing edge targets, missing start step, and unreachable required terminals.

#### Scenario: Server rejects a missing edge target
- **WHEN** a flow config with a missing edge target is submitted
- **THEN** the write is rejected and the previous valid config remains stored

### Requirement: Domain step catalog matches the live runtime
The domain step catalog SHALL include every type the live Twilio executor handles, including `webhook`, `n8n_trigger`, `hubspot`, `gather`, and `memory`.

#### Scenario: Live runtime accepts a webhook step
- **WHEN** a flow containing a `webhook` step is saved
- **THEN** domain validation recognizes `webhook` as a known type
