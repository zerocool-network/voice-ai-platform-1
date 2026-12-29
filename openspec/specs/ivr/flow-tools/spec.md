# ivr/flow-tools

## Purpose

Describe the integration steps that an IVR flow can invoke during a call: MCP tools, webhooks, n8n, HubSpot, knowledge, and Conversation Memory.

## Requirements

### Requirement: MCP tool step
An `mcp_tool` step SHALL call a configured MCP server and tool, store the textual result in call context, speak a short result or error, and redirect when `next` is set.

#### Scenario: Configured MCP tool stores its result
- **WHEN** an `mcp_tool` step with server, tool, and variable is executed and the call succeeds
- **THEN** the call context contains the tool text under that variable

### Requirement: Webhook step calls the configured URL
A `webhook` step SHALL send an HTTP request to the URL stored on the step, speak success or failure, and continue when `next` is set. The current implementation does not apply a destination allowlist before the request.

#### Scenario: Webhook uses the step URL as given
- **WHEN** a `webhook` step with a non-empty URL is executed
- **THEN** the runtime issues an HTTP request to that URL

### Requirement: Memory configuration is incomplete
Conversation Memory lookup SHALL read `twilio.conversation_memory_store_id`. The current Twilio config file does not define that key.

#### Scenario: Missing store id prevents a memory lookup
- **WHEN** a memory search runs and `twilio.conversation_memory_store_id` is unset
- **THEN** the memory service returns no profile
