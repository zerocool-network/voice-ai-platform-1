# ivr/flow-simulation

## Purpose

Describe the current flow simulator used by the builder, including which paths it actually walks.

## Requirements

### Requirement: Simulator walks a single path from start_step
The simulator SHALL start at `start_step`, visit at most 20 steps, and stop on `hangup`, a missing step, or a repeated step id.

#### Scenario: Repeated step is reported as a loop
- **WHEN** simulation reaches a step id that was already visited
- **THEN** the result list includes a loop error and simulation stops

### Requirement: Condition simulation takes the first branch
When the current step is `condition`, the simulator SHALL ignore expressions and follow the first branch `next`, otherwise `elseNext`, otherwise `next`.

#### Scenario: First branch is always chosen
- **WHEN** a condition step has two branches
- **THEN** simulation continues to the first branch target

### Requirement: Goto and digit routes are not followed
After a non-condition step, the simulator SHALL continue to `step.next`. It SHALL NOT follow `goto.config.target` or `ask`/`gather` digit options.

#### Scenario: Goto simulation does not jump to target
- **WHEN** the current step is `goto` with `config.target` set and `next` empty
- **THEN** simulation ends after the goto step instead of visiting the target

### Requirement: Simulation does not call live tools
Simulation SHALL stub `mcp_tool`, `webhook`, `voice_agent`, `analyze`, and `memory` with canned text. It SHALL NOT place calls or invoke live integrations.

#### Scenario: MCP simulation returns stub text
- **WHEN** simulation visits an `mcp_tool` step
- **THEN** the result status is ok and the output is simulated text
