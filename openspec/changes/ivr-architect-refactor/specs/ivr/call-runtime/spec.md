# Spec Delta

## MODIFIED Requirements

### Requirement: Analyze step is a pass-through
An `analyze` step SHALL remain a documented pass-through until Conversation Intelligence operators are specified. It SHALL redirect when `next` is set and SHALL NOT claim that analysis ran.

#### Scenario: Analyze with a successor only redirects
- **WHEN** an `analyze` step with a successor is executed
- **THEN** the TwiML is a redirect and the call log does not record a completed analysis

## REMOVED Requirements

### Requirement: Memory step returns after lookup
**Reason**: Returning empty TwiML after a memory lookup ends the call even when a successor exists.
**Migration**: Use requirement "Memory step continues the flow".

## ADDED Requirements

### Requirement: Memory step continues the flow
A `memory` step SHALL look up Twilio Conversation Memory using the caller number and the configured store id. When a profile is found, the runtime SHALL store the retrieved traits in call context. Whether or not a profile is found, the runtime SHALL continue to `next` when `next` is set. When memory is not configured, the runtime SHALL speak a localized error and still continue if `next` is set.

#### Scenario: Memory lookup continues to the successor
- **WHEN** a `memory` step runs and a successor step is configured
- **THEN** the returned TwiML redirects to `/twilio/step`

### Requirement: Runtime terminals
The runtime SHALL treat `hangup` and `transfer` as terminals. A `voice_agent` step SHALL be terminal unless the captured vendor TwiML contract provides a verified continuation back to `/twilio/step`.

#### Scenario: Transfer ends graph execution
- **WHEN** a `transfer` step dials a configured destination
- **THEN** the runtime does not execute a successor step from that node

### Requirement: Prompt answers are stored under the configured variable
When an `ask` or `gather` step has `config.variable`, the runtime SHALL store the caller's answer under that name in call context, in addition to `digits`, `speech` and `input`. When the prompt ends without an answer, the runtime SHALL clear that variable and the generic input variables, so a loop never branches on an earlier answer. `contains` comparisons SHALL ignore case, because Twilio returns capitalized transcripts.

#### Scenario: Spoken answer routes a condition
- **WHEN** a caller answers "Yes." to a prompt with variable `more_help` and the next condition is `{{more_help contains yes}}`
- **THEN** the runtime follows that branch

#### Scenario: Silence does not reuse the previous answer
- **WHEN** a caller answered a prompt earlier and stays silent when it is asked again
- **THEN** the variable is absent from call context and the condition follows its else branch
