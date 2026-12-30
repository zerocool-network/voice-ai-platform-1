# Spec Delta

## REMOVED Requirements

### Requirement: Canvas to config conversion
**Reason**: Condition edges created on the canvas are dropped when `branchLabel` is missing, so the stored graph diverges from the diagram.
**Migration**: Use requirement "Canvas persists every runtime edge".

### Requirement: Goto is stored as a target id
**Reason**: Goto destinations currently exist only as a typed id and are not drawn as canvas edges.
**Migration**: Use requirement "Goto is a visible canvas edge".

### Requirement: Start step fallback
**Reason**: Falling back to the first canvas node can silently change the live entrypoint.
**Migration**: Use requirement "Start step is explicit".

## ADDED Requirements

### Requirement: Canvas persists every runtime edge
The builder SHALL convert canvas nodes and edges into stored steps. A linear edge from a non-condition source SHALL write that source step `next`. A condition edge SHALL write `branches[].next` or `elseNext` from the source handle, including when the edge is first created on the canvas. Digit edges SHALL write `config.options` and SHALL NOT overwrite fallback `next`.

#### Scenario: Condition handle connection is persisted
- **WHEN** a condition node is connected on the canvas from a branch or else handle
- **THEN** saving the canvas writes that connection into `branches[].next` or `elseNext`

### Requirement: Goto is a visible canvas edge
A `goto` step SHALL store its destination in `config.target`. The canvas SHALL draw an outgoing edge for that target and SHALL update `config.target` when the editor reconnects that edge.

#### Scenario: Goto canvas edge updates the stored target
- **WHEN** an editor connects a goto node to another node on the canvas
- **THEN** the stored step keeps `config.target` equal to the destination node id and the canvas draws that edge

### Requirement: Start step is explicit
The builder SHALL persist an explicit start node id chosen by the editor. The runtime SHALL execute `start_step`. The first node in the canvas list SHALL NOT become the start step unless the editor selected it.

#### Scenario: Save stores the selected start node
- **WHEN** a flow is saved and the editor has selected a start node
- **THEN** the saved config stores that node id as `start_step`

### Requirement: Canvas round trip
Loading a stored flow onto the canvas and saving it again SHALL preserve `start_step`, every `next`, every condition branch target, every digit option, and every goto target.

#### Scenario: Reload after save keeps condition branches
- **WHEN** a flow with two condition branches is saved and reopened
- **THEN** both branch edges are visible and still stored on the same targets
