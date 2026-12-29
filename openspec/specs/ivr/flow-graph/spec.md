# ivr/flow-graph

## Purpose

Describe how the visual IVR builder converts between the canvas graph and the stored flow configuration that the call runtime later executes.

## Requirements

### Requirement: Stored flow shape
The system SHALL persist a flow as `start_step` plus a `steps` map. Domain loading SHALL reject a missing `start_step`, missing `steps`, empty `steps`, or a `start_step` that is not present in `steps`.

#### Scenario: Domain rejects a missing start step
- **WHEN** a flow config without `start_step` is loaded
- **THEN** loading fails and the flow is not accepted as executable

### Requirement: Canvas to config conversion
The builder SHALL convert canvas nodes and edges into stored steps. A linear edge from a non-condition source SHALL write that source step `next`. Condition edges SHALL write `branches[].next` or `elseNext` only when the edge carries `data.branchLabel`. Digit edges SHALL NOT overwrite `next`.

#### Scenario: Condition edge without a branch label is dropped
- **WHEN** a condition node is connected on the canvas and the new edge has no `branchLabel`
- **THEN** saving the canvas does not write that connection into `branches[].next` or `elseNext`

### Requirement: Digit routing source of truth
Digit routes for `ask` and `gather` SHALL be stored in `config.options`. Canvas digit edges SHALL be derived from that map when the flow is loaded.

#### Scenario: Digit edge is drawn from stored options
- **WHEN** a saved `ask` step contains `options: { "1": "sales" }`
- **THEN** the canvas shows a digit edge labeled `1` toward `sales`

### Requirement: Goto is stored as a target id
A `goto` step SHALL store its destination in `config.target`. The canvas SHALL NOT require an outgoing edge to persist that destination.

#### Scenario: Goto target is a typed step id
- **WHEN** an editor sets a goto target in the properties panel
- **THEN** the stored step keeps `config.target` and the canvas does not draw an outgoing goto edge

### Requirement: Start step fallback
When the canvas is saved without an explicit start id, the builder SHALL use the previously stored `start_step` if present, otherwise the first node in the current node list.

#### Scenario: Save keeps the previous start step
- **WHEN** a flow is saved and `config.start_step` is already set
- **THEN** the saved config keeps that `start_step`
