# Spec Delta

## MODIFIED Requirements

### Requirement: Simulation does not call live tools
Simulation SHALL invoke tool ports in mock mode using scenario fixtures. It SHALL NOT place calls or invoke live integrations.

#### Scenario: MCP simulation returns stub text
- **WHEN** simulation visits an `mcp_tool` step and the scenario provides a mock result
- **THEN** the walked path records that mock result and no live MCP server is called

## REMOVED Requirements

### Requirement: Condition simulation takes the first branch
**Reason**: Always taking the first branch cannot certify condition routing.
**Migration**: Use requirement "Condition simulation evaluates scenario variables".

### Requirement: Goto and digit routes are not followed
**Reason**: The live runtime follows goto targets and digit options; simulation must do the same.
**Migration**: Use requirement "Simulation follows goto and digit routes".

## ADDED Requirements

### Requirement: Condition simulation evaluates scenario variables
When the current step is `condition`, the simulator SHALL evaluate branch expressions against the scenario variables and SHALL follow the matching branch, otherwise `elseNext`, otherwise `next`.

#### Scenario: Matching branch is chosen from scenario variables
- **WHEN** a condition step has two branches and the scenario variables match the second expression
- **THEN** simulation continues to the second branch target

### Requirement: Simulation follows goto and digit routes
After a `goto` step, the simulator SHALL continue to `config.target`. After an `ask` or `gather` step, the simulator SHALL follow `config.options` for the scenario digit when present, otherwise `next`.

#### Scenario: Goto simulation visits the target
- **WHEN** the current step is `goto` with `config.target` set
- **THEN** simulation visits the target step

### Requirement: Simulation scenario input
The simulate endpoint SHALL accept a scenario payload with optional digits, speech, and variables. The response SHALL include the ordered path and any validation errors.

#### Scenario: Builder simulation sends a digit
- **WHEN** the builder simulates a saved flow with digit `2`
- **THEN** the response path follows the stored option for digit `2` when that option exists
