# Spec Delta

## Purpose

Defines the call-flow architect: a single graph of IVR nodes and tools that can be validated, simulated, and executed without inventing runtime behavior.

## ADDED Requirements

### Requirement: Architect node catalog
The architect SHALL expose the live IVR node types used by the Twilio runtime, including menu, branch, tool, memory, transfer, hangup, and voice-agent nodes. Each node SHALL declare its required configuration before a flow can be activated.

#### Scenario: Voice-agent node requires an agent id
- **WHEN** a flow contains a `voice_agent` node without an ElevenLabs agent id
- **THEN** validation fails and the flow cannot be activated

### Requirement: Functional tools
Each tool node SHALL execute through a tenant-scoped adapter. Success SHALL store the tool result in call context. Failure SHALL be recorded on the call and SHALL continue or end according to the node `next` edge.

#### Scenario: Failed MCP tool does not hang the call silently
- **WHEN** an MCP tool call returns an error and the node has a successor
- **THEN** the caller hears a failure prompt and the call continues to that successor

### Requirement: Architect validation before execution
The architect SHALL refuse to activate or test-call a flow whose graph fails domain validation.

#### Scenario: Invalid graph cannot start a test call
- **WHEN** an editor requests a test call for a flow with a missing edge target
- **THEN** the test call is not placed and the validation errors are returned

### Requirement: Architect simulation
The architect SHALL simulate a flow from a scenario that includes optional digits, speech, and variables, walking the same next-step rules as the live runtime, with tools mocked.

#### Scenario: Simulation follows a digit route
- **WHEN** a scenario submits digit `1` on an ask node whose options map `1` to `sales`
- **THEN** the simulation path visits `sales`
