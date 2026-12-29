# ivr/flow-validation

## Purpose

Describe how flows are checked before save, and which checks currently exist only in the browser.

## Requirements

### Requirement: Browser validation uses the first canvas node
The builder validator SHALL compute reachability from `nodes[0]`. It SHALL require at least one reachable `hangup` node. It SHALL block save in the builder when the error count is greater than zero.

#### Scenario: Flow without hangup cannot be saved from the builder
- **WHEN** the canvas has nodes and none of them is `hangup`
- **THEN** the builder reports a global error and save is blocked

### Requirement: Server save does not validate the graph
Web flow updates SHALL accept a JSON config when `FlowConfig` can load `start_step` and `steps`. The server SHALL NOT currently reject unreachable nodes, missing terminals, or unknown step types.

#### Scenario: API-equivalent save can persist a graph the builder would reject
- **WHEN** a flow config with a valid `start_step` and no `hangup` step is submitted through a path that skips builder validation
- **THEN** domain loading can still accept that config

### Requirement: Domain step catalog is incomplete
The domain `StepType` enum SHALL list the step types known to the unused in-process executor. The live Twilio executor also handles `webhook`, `n8n_trigger`, `hubspot`, `gather`, and `memory`, which are absent from that enum.

#### Scenario: Live runtime accepts a webhook step
- **WHEN** the Twilio runtime executes a step whose type is `webhook`
- **THEN** the webhook step handler runs
