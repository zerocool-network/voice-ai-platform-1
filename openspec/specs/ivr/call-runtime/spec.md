# ivr/call-runtime

## Purpose

Describe how an inbound Twilio call walks a stored IVR flow, emits TwiML, and advances from one step to the next.

## Requirements

### Requirement: Inbound call starts at start_step
On a verified inbound webhook, the system SHALL resolve the tenant and active flow, set the call current step to `start_step`, and return the TwiML produced for that step.

#### Scenario: Active flow executes its start step
- **WHEN** Twilio posts an inbound call for a number mapped to an active flow
- **THEN** the response is TwiML for that flow `start_step`

### Requirement: Step webhook advances the call
On `/twilio/step`, the system SHALL load the call current step, persist digits or speech into call context, compute the next step, and execute that next step. If no next step exists, the system SHALL hang up.

#### Scenario: Gather digits select the next step
- **WHEN** Twilio posts digits that match `config.options` on the current ask step
- **THEN** the call current step becomes the mapped target and that target is executed

### Requirement: Classic IVR verbs
The runtime SHALL emit Twilio TwiML for `say`, `ask`/`gather`, `condition`, `goto`, `transfer`, and `hangup`. Steps that continue the flow SHALL redirect to `/twilio/step` when a successor exists.

#### Scenario: Say with a successor redirects
- **WHEN** a `say` step with a non-null `next` is executed
- **THEN** the TwiML contains `<Say>` followed by a redirect to the step webhook

### Requirement: Memory step returns after lookup
A `memory` step SHALL look up Twilio Conversation Memory using the caller number. After the lookup, the current implementation returns the TwiML response without a redirect, including when no profile is found.

#### Scenario: Memory lookup does not continue the flow
- **WHEN** a `memory` step runs and a successor step is configured
- **THEN** the returned TwiML does not redirect to `/twilio/step`

### Requirement: Analyze step is a pass-through
An `analyze` step SHALL log its config and redirect to `/twilio/step` only when `next` is set. It SHALL NOT call Conversation Intelligence.

#### Scenario: Analyze with a successor only redirects
- **WHEN** an `analyze` step with a successor is executed
- **THEN** the TwiML is a redirect and no analysis request is required for the call to continue
