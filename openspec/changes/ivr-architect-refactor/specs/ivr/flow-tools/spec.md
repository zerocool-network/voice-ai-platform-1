# Spec Delta

## REMOVED Requirements

### Requirement: Webhook step calls the configured URL
**Reason**: The runtime currently requests any configured URL, including destinations that must be denied.
**Migration**: Use requirement "Webhook step calls only allowed URLs".

### Requirement: Memory configuration is incomplete
**Reason**: The memory store id is read from a config key that is not defined.
**Migration**: Use requirement "Memory store id comes from configuration".

## ADDED Requirements

### Requirement: Webhook step calls only allowed URLs
A `webhook` step SHALL send an HTTP request only to an HTTPS URL allowed for the tenant. Private, loopback, and link-local destinations SHALL be rejected. On allowlist failure the runtime SHALL speak an error and continue when `next` is set.

#### Scenario: Disallowed webhook URL is not requested
- **WHEN** a `webhook` step URL is not on the tenant allowlist
- **THEN** the runtime does not issue the HTTP request and continues or ends according to `next`

### Requirement: Memory store id comes from configuration
Conversation Memory lookup SHALL read a store id from configuration populated by environment. The store id SHALL NOT be hardcoded. If the store id is missing, memory lookup SHALL fail closed and the memory step SHALL follow the continuity rule in `ivr/call-runtime`.

#### Scenario: Missing store id does not hang the call
- **WHEN** a memory search runs and the store id is unset
- **THEN** the memory service returns no profile and the call does not hang on empty TwiML

### Requirement: Tool credentials stay on the server
Tool adapters SHALL read secrets from tenant or environment configuration. Flow config SHALL store tool identifiers and non-secret parameters only.

#### Scenario: Flow JSON has no provider API key
- **WHEN** a flow with an MCP or webhook tool is saved
- **THEN** the stored config does not contain the provider API key
