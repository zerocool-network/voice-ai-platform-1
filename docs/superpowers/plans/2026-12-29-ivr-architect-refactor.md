# IVR Architect Refactor Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking. After each completed task, tick the matching checkbox here and in `openspec/changes/ivr-architect-refactor/tasks.md`, then append a dated entry to the Learning log.

**Goal:** Turn the visual IVR builder into a call-flow architect: one persisted graph, server-side validation, faithful simulation with mocked tools, runtime continuity, and ElevenLabs Register Call handoff for `voice_agent`.

**Architecture:** Domain owns graph invariants (`StepType`, `FlowGraphValidator`, next-step walker). The React Flow canvas is a view of that graph. Live calls stay on Twilio TwiML through `FlowExecutor`. `voice_agent` hands off with ElevenLabs Register Call after a captured TwiML fixture. Simulation walks the same next-step rules with mocked ports. ConversationRelay is not the agent brain.

**Tech Stack:** Laravel 13.18.0, PHP 8.3.38, Inertia Laravel v2, React 19, `@xyflow/react`, Twilio PHP SDK 8.11.6, existing ElevenLabs HTTP client, PHPUnit 12, OpenSpec 2.4.1. No new Composer or NPM packages in this plan.

**Spec:** `openspec/changes/ivr-architect-refactor/` (proposal, design, capability deltas). Baseline: `openspec/specs/ivr/*/spec.md`. ADRs (Proposed): `docs/adr/2026-12-29-ivr-graph-source-of-truth.md`, `docs/adr/2026-12-29-elevenlabs-register-call-handoff.md`, `docs/adr/2026-12-29-ivr-telephony-fail-closed.md`.

**Skills to apply on every implementation slice:** ECC `search-first`, `laravel-tdd`, `laravel-patterns`, `laravel-security`, `laravel-verification`; project `laravel-best-practices`, `inertia-react-development`; ECC `react-patterns`, `react-testing`, `frontend-a11y`. React Doctor via `npx react-doctor@latest` after JSX changes (do not add it as a dependency). Laravel Boost `search-docs` was unavailable during planning (`laravel-boost` MCP discovery failed); use official Laravel/Twilio/ElevenLabs docs and this plan’s cited files instead of guessing APIs.

## Global Constraints

- Every claim about current behavior must cite a repository file or a vendor document. Do not invent runtime facts. (`openspec/config.yaml`)
- TDD: write the failing test, run it, implement the minimum, run it again. PHPUnit classes only. Create tests with `php artisan make:test --phpunit {name}`.
- After PHP edits: `vendor/bin/pint --dirty --format agent`.
- Do not change Composer or NPM dependencies without explicit approval. Out of scope in the OpenSpec proposal: `"changing Composer/NPM dependencies"`.
- Do not add `laravel/ai`, `elevenlabs/elevenlabs-php`, AutoBuilder, Vitest, or React Doctor as project dependencies in this change.
- Keep `twilio/sdk` for TwiML, `Twilio\Security\RequestValidator`, and `Twilio\Rest\Client`. Keep the existing ElevenLabs HTTP client unless a later approved slice proves the official PHP SDK covers Register Call.
- `ExecuteFlow` must not become a second live runtime. Live path stays `FlowExecutor` until a dedicated extraction task replaces it.
- Do not invent Register Call TwiML. Capture a sanitized fixture first. Register Call does not support transfers (ElevenLabs docs, 2026-12-29).
- Do not hardcode Twilio Conversation Memory store ids, API keys, or webhook allowlists.
- Do not stage unrelated working-tree noise: deleted `.scribe/**` and `media-stream-worker/node_modules/**`.
- Feature tests that persist `FlowModel` currently fail locally with `cURL error 7` against `127.0.0.1:7700` because `.env` sets `SCOUT_DRIVER=meilisearch` and `phpunit.xml` does not override Scout. Before Task 1, start Meilisearch on that host or record a failing Scout driver check. Do not assume CI is green.
- Existing factories: `Database\Factories\FlowModelFactory`, `Database\Factories\TenantFactory`. Twilio webhook tests disable `ValidateTwilioRequest` and fake `AiServiceInterface` (`tests/Feature/Twilio/WebhookFlowTest.php`).
- UI verification after canvas/builder changes: exercise save, simulate, and validation on the Herd site. If frontend changes are not visible, run `pnpm run build` or `pnpm run dev`.
- Do not commit unless the user asks.

## File map

| File | Responsibility |
|---|---|
| `app/Domain/Flow/ValueObjects/StepType.php` | Closed catalog of live step types |
| `app/Domain/Flow/Services/FlowGraphValidator.php` | Domain graph invariants |
| `app/Domain/Flow/Services/FlowGraphWalker.php` | Shared next-step rules for simulator (and later extraction) |
| `app/Domain/Voice/Services/VoiceAgentGateway.php` | Port for Register Call |
| `app/Infrastructure/Services/ElevenLabs/ElevenLabsRegisterCallAdapter.php` | Adapter using tenant API key |
| `app/Application/Flow/Services/FlowExecutor.php` | Live TwiML runtime |
| `app/Application/Flow/Services/SharedFlowLogic.php` | Existing condition expression evaluator — reuse, do not fork |
| `app/Services/FlowSimulator.php` | Scenario walker with mocked tools |
| `app/Http/Requests/FlowRequest.php` | Web save validation entry |
| `app/Http/Controllers/Api/FlowController.php` | API save validation entry |
| `app/Http/Controllers/Web/FlowController.php` | Test call must refuse invalid graphs |
| `app/Http/Controllers/Web/FlowTestController.php` | Scenario simulate endpoint |
| `resources/js/Components/FlowBuilder/flowConfig.js` | Canvas ↔ config conversion |
| `resources/js/Components/FlowBuilder/index.jsx` | Connect, start node, sync |
| `resources/js/Components/FlowBuilder/useFlowValidation.js` | Client projection of domain rules |
| `resources/js/Components/FlowBuilder/nodes/ConditionNode.jsx` | Always render else handle |
| `resources/js/Components/FlowBuilder/nodes/GotoNode.jsx` | Outgoing handle |
| `resources/js/Pages/Flows/Builder.jsx` | Save, simulate scenario UI |
| `config/twilio.php` | `conversation_memory_store_id` from env |
| `tests/fixtures/elevenlabs/register-call.twiml.xml` | Captured sanitized TwiML |
| `tests/js/flowConfig.test.mjs` | Node assertion of canvas conversion (no Vitest) |

## Verified starting facts (2026-12-29)

- `FlowExecutor::executeStep` handles: `say`, `gather`, `ask`, `llm`, `condition`, `goto`, `transfer`, `knowledge`, `webhook`, `mcp_tool`, `n8n_trigger`, `hubspot`, `hangup`, `voice_agent`, `analyze`, `memory`. (`app/Application/Flow/Services/FlowExecutor.php:76-94`)
- `StepType` is missing `webhook`, `n8n_trigger`, `hubspot`, `gather`. (`app/Domain/Flow/ValueObjects/StepType.php`)
- Canvas `NODE_TYPES` and node map include `webhook`, `n8n_trigger`, `hubspot`, `gather`. (`resources/js/Components/FlowBuilder/flowConfig.js:3`, `nodes/index.js`)
- `reactFlowToConfig` drops condition edges without `branchLabel`. `onConnect` adds a default edge with no `branchLabel`. (`flowConfig.js:147-168`, `index.jsx:184-191`)
- `buildEdges` never draws `goto`. `GotoNode` sets `hideSource`. (`flowConfig.js:43-99`, `GotoNode.jsx`)
- Digit edges are drawn from `config.options` and ignored on save. (`flowConfig.js:85-96`, `162-166`)
- Start fallback is `nodes[0].id`. (`flowConfig.js:172`, `index.jsx:77`)
- Client validation starts from `nodes[0]` and requires a reachable `hangup`. (`useFlowValidation.js:15-30`, `100-104`)
- `FlowRequest` accepts `config` as nullable JSON with no graph rules. (`app/Http/Requests/FlowRequest.php:38`)
- `memoryStep` returns `$response` with no redirect after lookup. (`FlowExecutor.php:804-842`) Unit tests currently have no memory cases. (`tests/Unit/Application/Flow/FlowExecutorTest.php`)
- `config/twilio.php` has no `conversation_memory_store_id`. `ConversationMemoryService` reads that key and returns null when unset. (`ConversationMemoryService.php:16-22`)
- Simulator always takes the first condition branch, then `step['next']` for non-condition types, so `goto` does not visit `config.target`. (`FlowSimulator.php:67-73`)
- Simulate route is `GET /flows/{flow}/simulate` with no scenario payload. Builder calls `axios.get`. (`routes/web.php:128`, `FlowTestController.php`, `Builder.jsx:138`)
- `voice_agent` emits ConversationRelay. Canvas default config has no `agent_id`. (`FlowExecutor.php:728-747`, `flowConfig.js:18`)
- `ElevenLabsAgentApiService` has `getSignedUrl`; repo has no Register Call caller.
- ConversationRelay command accepts sockets with no signature check. Media worker reads `elevenlabs_api_key` from the query string. (`ServeTwilioConversationRelay.php`, `media-stream-worker/src/ws-server.ts:97`)
- HTTP Twilio webhooks already validate `X-Twilio-Signature`. (`ValidateTwilioRequest.php`)
- Runtime condition evaluation lives in `SharedFlowLogic::evaluateCondition` and supports `==`, `!=`, numeric comparisons, `contains`, `exists`, `true`/`false`. It does not implement JavaScript `===`. (`SharedFlowLogic.php:92-104`)
- `tests/Feature/Integration/FlowSimulationIntegrationTest.php` uses expression `"input === '1'"`. That expression is not in the `SharedFlowLogic` operator set. Do not “fix” simulation by copying that expression; reuse the runtime evaluator and record the mismatch in the Learning log.
- Workspace ElevenLabs agent `Aron Entrantes` (`agent_0001m9jpvhdqezatmhvzgg89mncw`) exists. That does not prove this platform’s Twilio numbers route there.

## Learning log

Append one entry per completed task. Format:

```text
YYYY-MM-DD Task N.M — What was learned (file or vendor doc). What remains unverified.
```

### Entries

- 2026-12-29 Planning — OpenSpec `ivr-architect-refactor` is valid and unapplied. `laravel/ai` is not in `composer.lock`. Local FlowBuilderSaveTest currently errors because Meilisearch is down. Condition simulator test currently uses `===`, which the runtime evaluator does not implement.
- 2026-12-29 Capacity — 500 simultaneous calls is a feasible TwiML target, but the current webhook path is not certified. See `docs/superpowers/specs/2026-12-29-ivr-capacity-feasibility.md`. Local Herd FPM `max_children=20`. Call saves sync to Meilisearch. LLM/OpenAI can exceed Twilio’s 15s Voice timeout.
- 2026-12-29 Task 0 — PHP 8.3.38, Laravel 13.18.0, OpenSpec `ivr-architect-refactor --strict` valid. Working tree is on `main`. Herd Meilisearch 1.60.2 answers `{"status":"available"}` on `127.0.0.1:7700`. `scout.driver=meilisearch`, `scout.queue=false`. `FlowBuilderSaveTest` passed 3/3. `FlowExecutorTest` + `FlowSimulatorStubTest` passed 29/29. Inertia Laravel is now 3.8.0 and `@inertiajs/react` 3.12.0 (plan header still said v2 at planning time). `phpunit.xml` still does not override Scout; feature tests that persist Searchable models need the Herd Meilisearch service. Remains unverified: production Scout/Horizon, ElevenLabs live key (acceptance tests previously returned 401 `api_key_expired`).
- 2026-12-29 Task 1 — Appending the memory test to `FlowExecutorTest` failed with `Target class [config] does not exist` because that class extends `PHPUnit\Framework\TestCase` and `memoryStep` calls `config('twilio.account_sid')` (`FlowExecutor.php:818-820`). The test lives in Laravel `FlowExecutorMemoryStepTest` and fails because TwiML is empty `<Response/>` with no `<Redirect>` (`FlowExecutor.php:842`). Direct Node import of `flowConfig.js` fails with `ERR_MODULE_NOT_FOUND` for extensionless `./layoutFlow`; loading the same module through Vite `ssrLoadModule` then fails the assertion with `null !== 'yes'` (`flowConfig.js:152-161`). Goto simulator visits only `jump` (`FlowSimulator.php:67-73`). `config/twilio.php` has no `conversation_memory_store_id`. Production code was not changed in this task.
- 2026-12-29 Task 2 — Catalog test failed first on missing `gather`. Added `gather`, `webhook`, `n8n_trigger`, `hubspot` to `StepType`. Existing `StepTypeTest` counted 12 cases; updated to 16. `FlowGraphValidator` checks catalog types, successor ids, reachability from `start_step`, reachable terminals, and `voice_agent.agent_id`. `config.target` is a graph successor only for `goto`; `transferStep` reuses `config.target` as a dial destination (`FlowExecutor.php:308`). Validator tests 9/9 pass. Local templates: 7/8 valid; `ai-assistant` has no hangup/transfer/`voice_agent` (`FlowTemplates.php:126-133`). Local DB: 6/7 stored flows valid; stored `AI Assistant` fails the same terminal rule. `ExecuteFlow` still has no match arms for the new enum cases or `memory`; that unused path was left unchanged. Remains for Task 3: saving the AI Assistant template/flow will fail until the graph gains a terminal.
- 2026-12-29 Task 3 — Invalid web save previously redirected without session errors. `FlowRequest::after` now runs `FlowGraphValidator` on submitted config or the selected template. API store/update return 422. Import rejects invalid graphs; the old import fixture had a `say` step with no terminal (`FlowsPageTest.php` previous payload) and was updated to a valid say→hangup graph. Test call returns 422 before Twilio. `FlowsPageTest::test_update_persists_step_positions_in_config` previously saved a say-only graph; it now includes hangup so the position assertion still covers a valid write. Feature files listed in Task 3 plus `FlowsPageTest`, `FlowTemplateTest`, and `FlowCollaborationTest` passed 52/52. AI Assistant template/store remains invalid until a terminal is added.
- 2026-12-29 Task 4 — Client validation now starts at `config.start_step`. Transfer-only flow `Transfer Only Check` (`01a2c132-1531-7183-ada8-74d94eff8466`) showed Ready and Save Flow enabled; save updated the row (`updated_at=2026-12-29 09:46:54`). Customer Support IVR remained Ready with Save enabled. Stored AI Assistant showed Flow errors, mentioned Hangup/Transfer/Voice Agent, and Save Flow was disabled. Translations are DB-backed (`config/translation-loader.php`); `LanguageLinesSeeder` synced the new `ui` keys. `pnpm run lint` and `pnpm run type` passed. React Doctor scored 49 with two warnings on the pre-existing `onValidation` effect at `index.jsx:247`; those warnings were not introduced by the start-step argument change. Canvas still falls back to `nodes[0]` when syncing config (`index.jsx` `doSyncToConfig`); that remains Task 5.
- 2026-12-29 Task 5 — `reactFlowToConfig` now writes unlabeled `branch-{i}` handles, `else` handles, goto `config.target`, and digit `config.options` without replacing fallback `next`. Empty start stays empty instead of `nodes[0]`. `buildEdges` draws goto and condition edges with `sourceHandle`. Condition else handle is always rendered. Goto node has a source handle. Builder start select lists step ids. `node tests/js/flowConfig.test.mjs` printed `ok`. Lint and typecheck passed. React Doctor scored 49 with the same two pre-existing `onValidation` warnings, now at `index.jsx:263`. Browser: Customer Support IVR showed condition Transfer/else edges, start `welcome`, save kept `transfer_human`/`end` (`updated_at=2026-12-29 09:51:45`), reload kept 5 edges. Local fixture `Canvas Persist Check` (`01a2c136-8854-702c-9db2-509df1718cec`) drew `menu->sales--digit-1`, fallback `menu->invalid`, and `jump->done--goto`; save kept digit `sales`, fallback `invalid`, goto `done` (`updated_at=2026-12-29 09:52:06`); reload kept those 4 edges. Auto-layout still uses `nodes[0]` only as a layout origin when `start_step` is empty (`index.jsx` `doAutoLayout`). Digit handles are still absent on ask/gather nodes; digit edges load from `config.options` and persist if the edge carries `digit:` labels. Remains unverified: drawing a new unlabeled condition connection by dragging in the browser.
- 2026-12-29 Task 6 — Tenant settings expose timezone, language, Twilio, WhatsApp, and ElevenLabs keys (`TenantSettingsController.php`, `TenantSettingsRequest.php`, `TenantSeeder.php`). There is no tenant webhook-host allowlist, so egress uses `twilio.webhook_allowed_hosts` from `TWILIO_WEBHOOK_ALLOWED_HOSTS`; empty denies all. `WebhookDestinationGuard` allows `https://example.com/hook` only when `example.com` is listed, and denies HTTP, loopback, private, and link-local destinations even if those hosts are listed. `memoryStep` now redirects when `next` is set; unconfigured lookup speaks `speech.memory_unavailable`. Analyze already redirected with no `<Say>` before this task; feature tests now lock that pass-through. `call_logs` exists, but the Twilio inbound/step path does not write `CallLogModel` rows, so the analyze assertion that no analysis was recorded is currently a zero-row check. Local DB has one webhook step: flow `Webhook Notification` (`01a2c0a1-e89c-7022-a044-b7738a62f0f0`) URL `https://example.com/webhook/call-start`. That host is not allowlisted in this environment, so the live step will speak the blocked error until `example.com` is added to the env list. Task 6 tests plus `FlowExecutorTest` and `WebhookFlowTest` passed 74/74. Remains unverified: DNS rebinding of an allowlisted hostname to a private address, decimal/octal IP hosts, and live Conversation Memory HTTP against a real store id.
- 2026-12-29 Canvas usability — Knowledge Base Q&A (`01a2c0a1-e898-737f-a33f-d3b1ec21de38`) stored `position: null` on every step, so `configToReactFlow` auto-laid it out. `computeAutoLayout` previously raised a node’s layer when a later back-edge was visited; the Yes loop `check_follow_up → gather_question` pushed `gather_question` to the far right. First-visit layering now keeps `welcome → gather_question → search_knowledge → follow_up → check_follow_up → goodbye → hangup_step`. The steps palette was `absolute` over the canvas (`Toolbox.jsx`), so `welcome` sat under it. The palette is now a layout column. Node handles are left/right to match the left-to-right layout. Opening a flow centers the start node at a readable zoom; Fit View still shows the whole graph. `node tests/js/flowConfig.test.mjs` printed `ok`. Browser: Knowledge Base start node was fully on canvas, save kept the 7 left-to-right positions and Yes/else edges (`updated_at=2026-12-29 10:07:57`, flow now v2), reload kept those 7 edges. Customer Support IVR kept Transfer/No edges. Canvas Persist Check kept digit `1`, fallback, and goto edges. Remains: Task 7 simulator, Register Call fixture, and the rest of the architect runtime work. React Doctor still reports the two pre-existing `onValidation` warnings, now at `index.jsx:285`.
- 2026-12-29 i18n and modal UX — Translations are DB-backed (`config/translation-loader.php`, groups include `ui` and `integrations`). `LocaleCoverageTest` asserts every English catalog key exists in `es/de/fr/it/pt` and that frontend `t()`/`labelKey`/`titleKey`/`placeholderKey` keys exist in `lang/en`. `LanguageLinesSeeder` synced the local `language_lines` table. Tenant settings posted `locale`/`status` while the controller persisted `default_language`/`is_active` (`Tenant.jsx`, `TenantSettingsController.php`); the form now uses the persisted field names, and `TenantSettingsPageTest::test_update_saves_default_language_and_active_status` covers the write. Graph validator messages stay English in the domain class and are translated at the HTTP boundary by `FlowGraphErrorMessages`. Browser: Spanish tenant showed `Conectar cuenta de Twilio`, `Inglés`/`Español`/`Alemán`, and `Este (EE. UU.)`; Spanish dashboard axes showed `29 dic`; German dashboard showed `Betriebsübersicht` and `29. Dez.`; German Knowledge Base builder showed 7 nodes / 7 edges, `Sprechen`/`Erfassen`/`Auflegen`, `Bereit`, simulation `Schleife erkannt`; AI Assistant save stayed disabled with `Der Flow muss mindestens einen Hangup-, Transfer- oder Voice-Agent-Schritt enthalten`; Customer Support IVR stayed `Bereit` with save enabled. Scheduled-call modal is now a Catalyst Dialog with phone/time and frequency/timezone on 2-column rows (216px fields). Guest German Welcome showed `Plattform`/`Preise`/`Anmelden`. Related tests: LocaleCoverage+LocaleTest+TenantSettings+ScheduledCall+FlowSimulateLocale+Team+FlowBuilderSave 49/49; `node tests/js/flowConfig.test.mjs` printed `ok`. React Doctor scored 47 with the same two pre-existing `onValidation` warnings at `index.jsx:303`. Remains unverified in the browser: French/Italian/Portuguese chrome beyond catalog keys; Task 7 scenario simulator; AI Assistant still lacks a terminal.
- 2026-12-29 Task 7 — Scenario simulator now walks goto, digit `config.options`, and `SharedFlowLogic` conditions. `FlowGraphWalker` matches `FlowExecutor::determineNextStep`. `/flows/{flow}/simulate` accepts GET query and POST JSON `{digits,speech,variables,mocks}` and always returns `results` plus `errors`. Revisits are allowed; loops stop at 20 steps (`ui.simulation_max_steps`). SharedFlowLogic only evaluates operators inside `{{...}}`, so fixtures use `{{input == 1}}` rather than `{{input}} == 1`. Ask/gather `config.variable` is stored in simulation context; live `WebhookController` still writes only `digits`/`speech`/`input`. Browser: Appointment Reminder (`01a2c17d-263c-70fa-8c00-f0714684af92`) with digit `1` walked `greeting → confirm → handle → confirmed_msg → hangup_step`. Tests: walker+simulator+scenario+locale+integration+coverage 31/31 then scenario+coverage 13/13. Remains: Task 8 Register Call fixture; live ask variable assignment; Task 9–11.
- 2026-12-29 Task 8 — `POST https://api.elevenlabs.io/v1/convai/twilio/register-call` with NORA DEV-LOCAL (`agent_7801…`) returned HTTP 200 `application/xml`. Top-level verbs: `Response` → `Connect` → `Stream url="wss://api.elevenlabs.io/v1/convai/conversation"` with `<Parameter name="conversation_id">`. No `<Redirect>` and no `action` back to `/twilio/step`. Fixture sanitizes `conversation_id` to `conv_sanitized_fixture`. `RegisterCallFixtureTest` 1/1. Task 9 may return this captured TwiML; `voice_agent` cannot resume the IVR from this sample.
- 2026-12-29 Task 9 — Inbound and `/twilio/step` `voice_agent` TwiML now equals the captured fixture. Missing `agent_id` does not call the gateway and hangs up with `speech.voice_agent_unavailable`. `ElevenLabsAgentController` still reads `$tenant->settings()['elevenlabs_api_key']` as stored ciphertext; runtime Register Call decrypts through `TenantModel::elevenlabs_api_key` (`VoiceController` already uses that accessor). Fallback to `config('elevenlabs.api_key')` is allowed because `AppServiceProvider` already binds `ElevenLabsAgentService` with that config key. Fixture cannot resume `/twilio/step`, so walker/simulator/`determineNextStep` treat `voice_agent` as terminal. Builder node has no source handle and shows the terminal note. Webhook returns vendor XML unchanged via `executeStepXml`. Tests: Register Call + locale + walker + simulator + webhook + scenario 74/74. Browser: Appointment Reminder drop of Agente de voz showed the Spanish terminal note, agent field, and only a target handle; Save stayed disabled; reload restored 8 nodes. After Task 10, unused `FlowExecutor::voiceAgentStep` ConversationRelay TwiML was removed; `ServeTwilioConversationRelay`, `ConversationRelayHandler`, and `ConversationRelayUrl` remain. Remains: live ask `config.variable`; ElevenLabsAgentController ciphertext read.
- 2026-12-29 Task 10 — Twilio ConversationRelay onboarding requires `X-Twilio-Signature` on the WebSocket handshake, validated with the auth token and request URL. `textalk/websocket` Server exposes `getHeader()` only after `performHandshake()` already writes `101`. `TwilioSignedConversationRelayServer` validates during handshake and returns `403` before upgrade. Unsigned handshake test got `403`; signed handshake for `ConversationRelayUrl::websocket()` got `101`. Media worker now uses only `process.env.ELEVENLABS_API_KEY` and ignores query `elevenlabs_api_key`. Worker tests 23/23. Task 6 SSRF unit tests still deny HTTP, loopback, private, link-local, and empty allowlists. `media-stream-worker/dist/ws-server.js` still contains the old query-key read until the worker is rebuilt. Remains: Task 11; live ask `config.variable`.
- 2026-12-29 Task 11 — Gate: Flow/Twilio/simulator/builder tests 267/267 including handshake, Register Call adapter, and fixture. Pint dirty passed. `openspec validate ivr-architect-refactor --strict` valid. `pnpm run lint` and `pnpm run type` passed. React Doctor scored 46 with the two pre-existing `onValidation` warnings at `index.jsx:303` plus `Builder.jsx:458` array-index key on simulation errors from Task 7. PHPStan on `app` still reports 30 errors; none are in the new Register Call or handshake classes after unused ConversationRelay TwiML removal. Unrelated leftovers include `ExecuteFlow` unhandled `StepType` cases, Billing/Call analytics properties, HubSpot, MCP iterable types, and `ServeTwilioConversationRelay` `while (true)`. OpenSpec 8.4 stays unchecked: live `WebhookController` still does not persist ask/gather `config.variable`, `ElevenLabsAgentController` still reads ciphertext, AI Assistant still lacks a terminal, Zen `api_key_expired`, 500-call capacity uncertified, dirty `main` uncommitted. Full suite last ran 909/909 before Tasks 7–11.
- 2026-12-29 Task 12 (runtime gaps) — `PromptInputCapture` stores ask/gather answers under `config.variable` in live calls and is shared with `FlowSimulator`. Silence clears the previous answer; Twilio falls through to `<Redirect>` without `Digits`/`SpeechResult`. `contains` is now case-insensitive because transcripts arrive as `Yes.`/`Goodbye.`. Before this, a caller saying goodbye in AI Assistant returned to `ai_loop`. `ElevenLabsAgentController` uses the decrypted tenant key. `TenantSettingsController` stored the ElevenLabs key in plaintext and wrote `null` on every save, because `Tenant.jsx` does not send that field; both fixed. Migration `2026_12_29_150000_encrypt_plaintext_elevenlabs_api_keys` encrypts existing plaintext keys and has no rollback on purpose. `media-stream-worker/dist` rebuilt; no `elevenlabs_api_key` left in `dist/ws-server.js`. `INERTIA_SSR_ENABLED=false` in `phpunit.xml`: with Vite running, Inertia posted to `/__inertia_ssr` and broke two `HubSpotConsoleTest` cases. Correction: AI Assistant does have a terminal; all 7 local flows pass `FlowGraphValidator`. Gate: PHPUnit 944/944, PHPStan 0 errors (was 30), Pint, lint, type, worker 23/23, OpenSpec strict valid.
- 2026-12-29 Open after Task 12 — (1) `ActivityLogController` queries every tenant's activity without a tenant filter, and `TenantModel` logs `settings`. (2) `settings.twilio_auth_token` is stored in plaintext. (3) `composer audit`: 107 advisories in 17 packages; `pnpm audit --prod`: 21 (14 high). Updating needs approval. (4) `media-stream-worker/node_modules` is tracked in git (28,480 files). (5) `media-stream-worker/Dockerfile` copies `.env` into the image. (6) `mcpToolStep` interpolates caller variables into JSON before decoding; a quote in speech makes the arguments decode to `[]`. (7) `ExecuteFlow` is only used by tests. (8) AI Assistant has no runtime limit on silent loops, and each loop calls the LLM. (9) Zen key expired; 500-call capacity not certified; nothing committed. Tracked in `docs/superpowers/plans/2026-12-29-security-hardening.md`.

---

### Task 0: Preflight and documentation baseline

**Files:**
- Modify: `docs/superpowers/plans/2026-12-29-ivr-architect-refactor.md` (Learning log only)
- Read: `openspec/changes/ivr-architect-refactor/tasks.md`

**Interfaces:**
- Consumes: nothing
- Produces: confirmed test environment notes for later tasks

- [x] **Step 1: Record environment**

Run:

```bash
php -v
php artisan --version
openspec validate ivr-architect-refactor --strict
```

Expected: PHP 8.3.x, Laravel 13.x, OpenSpec valid.

- [x] **Step 2: Confirm Scout availability for feature tests**

Run:

```bash
php artisan test --compact tests/Feature/Web/FlowBuilderSaveTest.php
```

Expected today: errors containing `127.0.0.1:7700` unless Meilisearch is running. If it fails, start the Herd Meilisearch service and re-run. Do not change `phpunit.xml` in this task unless the re-run still cannot persist `FlowModel`. Append the outcome to the Learning log.

- [x] **Step 3: Confirm unit tests still pass**

Run:

```bash
php artisan test --compact tests/Unit/Application/Flow/FlowExecutorTest.php tests/Unit/Services/FlowSimulatorStubTest.php
```

Expected: PASS (these unit tests do not hit Meilisearch).

---

### Task 1: Evidence fixtures (OpenSpec 1.1–1.4)

**Files:**
- Modify: `tests/Unit/Application/Flow/FlowExecutorTest.php`
- Create: `tests/js/flowConfig.test.mjs`
- Modify: `tests/Unit/Services/FlowSimulatorStubTest.php`
- Create: `tests/Unit/Services/ConversationMemoryServiceConfigTest.php`
- Read: `app/Application/Flow/Services/FlowExecutor.php:804-842`
- Read: `resources/js/Components/FlowBuilder/flowConfig.js:147-168`
- Read: `app/Services/FlowSimulator.php:67-73`
- Read: `config/twilio.php`

**Interfaces:**
- Consumes: existing `FlowExecutor`, `reactFlowToConfig`, `FlowSimulator`
- Produces: four failing tests that later tasks turn green

- [x] **Step 1: Write the failing memory continuity test**

Append to `tests/Unit/Application/Flow/FlowExecutorTest.php`:

```php
public function test_memory_step_with_successor_redirects_after_lookup(): void
{
    $this->memoryService->method('searchProfile')->willReturn(null);

    $flow = $this->makeFlow([
        's1' => ['id' => 's1', 'type' => 'memory', 'config' => [], 'next' => 'hangup'],
        'hangup' => ['id' => 'hangup', 'type' => 'hangup'],
    ]);

    $twiml = (string) $this->executor->executeStep('s1', $flow, $this->makeCall());

    $this->assertStringContainsString('<Redirect>', $twiml);
    $this->assertStringContainsString('/twilio/step', $twiml);
}
```

`FlowExecutorTest` extends `PHPUnit\Framework\TestCase`, not Laravel `Tests\TestCase`. If `config()` is unavailable in that class, move this test to a new Laravel unit/feature test created with:

```bash
php artisan make:test --phpunit --unit Application/Flow/FlowExecutorMemoryStepTest
```

and boot the application the same way other Laravel tests do. Do not guess: run the test and record which base class worked.

- [x] **Step 2: Run memory test to verify it fails**

Run: `php artisan test --compact --filter=test_memory_step_with_successor_redirects_after_lookup`

Expected: FAIL because current TwiML has no `<Redirect>`.

- [x] **Step 3: Write the failing canvas conversion assertion**

Create `tests/js/flowConfig.test.mjs`:

```js
import assert from 'node:assert/strict';
import { reactFlowToConfig } from '../../resources/js/Components/FlowBuilder/flowConfig.js';

const nodes = [
  { id: 'cond', type: 'condition', position: { x: 0, y: 0 }, data: { branches: [{ label: 'Yes', expression: '{{input}} == 1', next: null }], elseNext: null } },
  { id: 'yes', type: 'hangup', position: { x: 200, y: 0 }, data: {} },
];

const edges = [
  { id: 'e1', source: 'cond', target: 'yes', sourceHandle: 'branch-0' },
];

const config = reactFlowToConfig(nodes, edges, 'cond');

assert.equal(config.steps.cond.config.branches[0].next, 'yes');
console.log('ok');
```

This uses Node already on the machine. Do not add Vitest.

- [x] **Step 4: Run the JS assertion to verify it fails**

Run: `node tests/js/flowConfig.test.mjs`

Expected: assertion failure because `branch.next` stays `null` when `branchLabel` is missing.

- [x] **Step 5: Write the failing goto simulator test**

Append to `tests/Unit/Services/FlowSimulatorStubTest.php`:

```php
public function test_simulator_follows_goto_target(): void
{
    $config = FlowConfig::fromArray([
        'start_step' => 'jump',
        'steps' => [
            'jump' => ['id' => 'jump', 'type' => 'goto', 'config' => ['target' => 'end'], 'next' => null],
            'end' => ['id' => 'end', 'type' => 'hangup', 'config' => []],
        ],
    ]);

    $results = (new FlowSimulator)->simulate($config);
    $ids = array_column($results, 'step_id');

    $this->assertSame(['jump', 'end'], $ids);
}
```

- [x] **Step 6: Run goto simulator test to verify it fails**

Run: `php artisan test --compact --filter=test_simulator_follows_goto_target`

Expected: FAIL because the walker uses `$step['next'] ?? null` after a goto.

- [x] **Step 7: Write the failing memory-config test**

Create with Artisan, then write:

```bash
php artisan make:test --phpunit --unit Services/ConversationMemoryServiceConfigTest
```

```php
<?php

namespace Tests\Unit\Services;

use Tests\TestCase;

class ConversationMemoryServiceConfigTest extends TestCase
{
    public function test_twilio_config_defines_conversation_memory_store_id_key(): void
    {
        $this->assertTrue(array_key_exists('conversation_memory_store_id', config('twilio')));
    }
}
```

- [x] **Step 8: Run memory-config test to verify it fails**

Run: `php artisan test --compact tests/Unit/Services/ConversationMemoryServiceConfigTest.php`

Expected: FAIL because the key is absent from `config/twilio.php`.

- [x] **Step 9: Tick OpenSpec 1.1–1.4 only after the four tests exist and fail for the documented reasons. Update the Learning log.**

Do not implement the production fixes in this task.

---

### Task 2: Domain catalog and graph validator (OpenSpec 2.1–2.2)

**Files:**
- Modify: `app/Domain/Flow/ValueObjects/StepType.php`
- Create: `app/Domain/Flow/Services/FlowGraphValidator.php`
- Create: `tests/Unit/Domain/Flow/StepTypeCatalogTest.php`
- Create: `tests/Unit/Domain/Flow/FlowGraphValidatorTest.php`

**Interfaces:**
- Consumes: `FlowConfig`
- Produces:
  - `StepType` cases: `Webhook = 'webhook'`, `N8nTrigger = 'n8n_trigger'`, `Hubspot = 'hubspot'`, `Gather = 'gather'`
  - `FlowGraphValidator::validate(FlowConfig $config): list<array{step_id: ?string, field: string, message: string}>`
  - Empty list means valid
  - Terminals: `hangup`, `transfer`, and `voice_agent` until Task 6 proves a resume path

- [x] **Step 1: Write failing catalog test**

```bash
php artisan make:test --phpunit --unit Domain/Flow/StepTypeCatalogTest
```

```php
public function test_catalog_includes_every_live_executor_type(): void
{
    $live = ['say', 'gather', 'ask', 'llm', 'condition', 'goto', 'transfer', 'knowledge', 'webhook', 'mcp_tool', 'n8n_trigger', 'hubspot', 'hangup', 'voice_agent', 'analyze', 'memory'];

    foreach ($live as $type) {
        $this->assertNotNull(StepType::tryFrom($type), $type);
    }
}
```

- [x] **Step 2: Run catalog test — expect FAIL on missing cases**

Run: `php artisan test --compact tests/Unit/Domain/Flow/StepTypeCatalogTest.php`

- [x] **Step 3: Add the missing enum cases only**

```php
case Gather = 'gather';
case Webhook = 'webhook';
case N8nTrigger = 'n8n_trigger';
case Hubspot = 'hubspot';
```

Keep existing cases. Re-run the catalog test until PASS. Pint.

- [x] **Step 4: Write failing validator tests**

```bash
php artisan make:test --phpunit --unit Domain/Flow/FlowGraphValidatorTest
```

Cover:

1. missing edge target → at least one error
2. start step missing from steps → already thrown by `FlowConfig`; validator is called only with a constructed `FlowConfig`
3. unreachable hangup/transfer/`voice_agent` → error
4. reachable `transfer` with no hangup → valid
5. unknown type `telepathy` → error
6. `voice_agent` without `agent_id` → error (required by architect spec; implement the rule here even though canvas default currently omits `agent_id`)

Minimal missing-target test:

```php
public function test_missing_next_target_is_invalid(): void
{
    $config = FlowConfig::fromArray([
        'start_step' => 's1',
        'steps' => [
            's1' => ['id' => 's1', 'type' => 'say', 'config' => ['text' => 'Hi'], 'next' => 'missing'],
            'hangup' => ['id' => 'hangup', 'type' => 'hangup', 'config' => []],
        ],
    ]);

    $errors = (new FlowGraphValidator)->validate($config);

    $this->assertNotSame([], $errors);
}
```

- [x] **Step 5: Run validator tests — expect FAIL because class does not exist**

- [x] **Step 6: Implement `FlowGraphValidator`**

Create with `php artisan make:class Domain/Flow/Services/FlowGraphValidator`.

Validation rules, taken from the spec, not invented extras:

- every `steps.*.type` maps to `StepType`
- every referenced successor exists: `next`, `config.branches[].next`, `config.elseNext`, `config.options.*`, `config.target`
- BFS/DFS from `start_step` using those successors
- at least one reachable terminal among `hangup`, `transfer`, `voice_agent`
- `voice_agent` requires non-empty `config.agent_id`

Return structured errors. No HTTP here.

- [x] **Step 7: Re-run validator tests until PASS. Pint. Learning log.**

---

### Task 3: Server validation on writes and test call (OpenSpec 2.3)

**Files:**
- Modify: `app/Http/Requests/FlowRequest.php`
- Modify: `app/Http/Controllers/Web/FlowController.php` (`update`, `test`)
- Modify: `app/Http/Controllers/Api/FlowController.php` (`store`, `update`)
- Modify: `tests/Feature/Web/FlowBuilderSaveTest.php`
- Modify: `tests/Feature/Api/FlowApiTest.php`
- Modify: `tests/Feature/Web/FlowTestCallTest.php`

**Interfaces:**
- Consumes: `FlowGraphValidator::validate`
- Produces: invalid graphs rejected; previous config unchanged

- [x] **Step 1: Write failing web save test**

Append to `FlowBuilderSaveTest`:

```php
public function test_update_rejects_graph_with_missing_edge_target(): void
{
    $flow = FlowModelFactory::new()->create([
        'tenant_id' => $this->user->tenant_id,
        'version' => 1,
    ]);
    $original = $flow->config;

    $config = [
        'start_step' => 's1',
        'steps' => [
            's1' => ['id' => 's1', 'type' => 'say', 'config' => ['text' => 'Hi'], 'next' => 'missing'],
            'hangup' => ['id' => 'hangup', 'type' => 'hangup', 'config' => []],
        ],
    ];

    $this->actingAs($this->user)
        ->patch("/flows/{$flow->id}", [
            'name' => $flow->name,
            'description' => $flow->description,
            'language' => $flow->language,
            'is_active' => true,
            'config' => json_encode($config),
        ])
        ->assertSessionHasErrors();

    $this->assertSame($original, FlowModel::findOrFail($flow->id)->config);
}
```

Existing valid save tests in this file must keep passing.

- [x] **Step 2: Run — expect FAIL because invalid graph currently saves**

- [x] **Step 3: Call the validator from `FlowRequest` (decode JSON config, collect errors) and from API store/update. Reject before `FlowRepository::save`.**

Do not accept invalid graphs on import without checking `FlowController::import` — if import currently skips `FlowRequest`, add the same validator there and a test.

- [x] **Step 4: Write failing test-call test: invalid graph returns 422 and does not call Twilio**

Reuse `FlowTestCallTest` mocking of `Twilio\Rest\Client`. Assert `calls->create` is never invoked.

- [x] **Step 5: Implement the test-call guard in `FlowController::test`.**

- [x] **Step 6: Re-run the three feature files. Pint. Learning log.**

---

### Task 4: Builder validation uses start_step and real terminals (OpenSpec 2.4)

**Files:**
- Modify: `resources/js/Components/FlowBuilder/useFlowValidation.js`
- Modify: `resources/js/Components/FlowBuilder/index.jsx` (pass `start_step` into the hook)
- Modify: `resources/js/Pages/Flows/Builder.jsx` if needed to pass start id

**Interfaces:**
- Consumes: canvas nodes/edges and `config.start_step`
- Produces: client errors aligned with Task 2 rules that can be evaluated without a server round-trip: start reachability, missing hangup-or-transfer-or-voice_agent terminal, required node fields

- [x] **Step 1: Change `useFlowValidation(nodes, edges, startStepId)` so reachability starts at `startStepId`, not `nodes[0]`.**
- [x] **Step 2: Replace hangup-only global errors with: missing reachable terminal among `hangup`, `transfer`, `voice_agent`.**
- [x] **Step 3: Require `agent_id` on `voice_agent` nodes.**
- [x] **Step 4: Run `pnpm run lint` and `pnpm run type`.**
- [x] **Step 5: Run `npx react-doctor@latest --verbose --scope changed` after the JSX edits.**
- [x] **Step 6: Browser-check a transfer-only flow: save is not blocked solely for missing hangup. Learning log.**

No JS unit runner will be added. Keep `tests/js/flowConfig.test.mjs` for conversion only.

---

### Task 5: Canvas persistence (OpenSpec 3.1–3.5)

**Files:**
- Modify: `resources/js/Components/FlowBuilder/flowConfig.js`
- Modify: `resources/js/Components/FlowBuilder/index.jsx`
- Modify: `resources/js/Components/FlowBuilder/nodes/ConditionNode.jsx`
- Modify: `resources/js/Components/FlowBuilder/nodes/GotoNode.jsx`
- Modify: `tests/js/flowConfig.test.mjs`
- Modify: `resources/js/Pages/Flows/Builder.jsx` (explicit start control)

**Interfaces:**
- Consumes: React Flow nodes/edges
- Produces: stored `next`, `branches[].next`, `elseNext`, `config.options`, `config.target`, `start_step`

- [x] **Step 1: Extend `tests/js/flowConfig.test.mjs` with assertions for unlabeled condition handles, else handle, goto target, digit option write without overwriting fallback `next`, and explicit start id. Run and keep the new assertions red where behavior is still wrong.**

Condition persistence rule: if `sourceHandle` is `else`, write `elseNext`. If `sourceHandle` matches `branch-{i}`, write `branches[i].next`. If `branchLabel` is present, keep the current label path.

- [x] **Step 2: Update `onConnect` so condition/goto/digit connections set `sourceHandle` and, when possible, `data.branchLabel`.**
- [x] **Step 3: Always render the else handle on `ConditionNode`.**
- [x] **Step 4: Remove `hideSource` from `GotoNode` and draw goto edges in `buildEdges` from `config.target`.**
- [x] **Step 5: On save, canvas digit connections write `config.options[digit] = target` and leave fallback `next` unchanged.**
- [x] **Step 6: Add an explicit start-node control. Stop using `nodes[0]` unless the editor selected that node.**
- [x] **Step 7: `node tests/js/flowConfig.test.mjs` must print `ok`. Lint, typecheck, React Doctor, browser round-trip: save, reload, edges still present. Learning log.**

---

### Task 6: Runtime continuity, memory config, analyze pass-through, webhook allowlist (OpenSpec 4.1–4.5)

**Files:**
- Modify: `app/Application/Flow/Services/FlowExecutor.php` (`memoryStep`, `webhookStep`, `analyzeStep`)
- Modify: `config/twilio.php`
- Modify: `.env.example` (add `TWILIO_CONVERSATION_MEMORY_STORE_ID=` with empty value)
- Create: `app/Application/Flow/Services/WebhookDestinationGuard.php`
- Modify: `tests/Unit/Application/Flow/FlowExecutorTest.php` or the Laravel memory test from Task 1
- Create: `tests/Unit/Application/Flow/WebhookDestinationGuardTest.php`
- Modify: `tests/Feature/Twilio/WebhookFlowTest.php`

**Interfaces:**
- Consumes: `ConversationMemoryService`, `config('twilio.conversation_memory_store_id')`
- Produces: memory/analyze/webhook always redirect when `next` is set; disallowed webhook URLs never requested

- [x] **Step 1: Make Task 1 memory test pass by redirecting when `next` is set, including when no profile is found or memory is unconfigured. Speak the existing localized `speech.memory_unavailable` when lookup cannot run. Store traits only when a profile exists.**

Do not hardcode a store id. Add:

```php
'conversation_memory_store_id' => env('TWILIO_CONVERSATION_MEMORY_STORE_ID'),
```

- [x] **Step 2: Add a feature test that `analyze` with `next` returns only a redirect and does not claim analysis ran.**
- [x] **Step 3: Write failing tests for `WebhookDestinationGuard`: allow `https://example.com/hook`; deny `http://example.com/hook`, `https://127.0.0.1/hook`, `https://10.0.0.1/hook`, `https://169.254.169.254/`. Tenant allowlist source must be an existing tenant setting if one exists; if none exists, record that in the Learning log and use a config list `twilio.webhook_allowed_hosts` populated from env, empty meaning deny all webhook egress. Do not invent a tenant UI.**
- [x] **Step 4: `webhookStep` consults the guard before `Http::`. On denial, speak an error and continue if `next` is set.**
- [x] **Step 5: Add a continuity audit test that every continuing type with `next` emits `<Redirect>`: `say`, `memory`, `analyze`, `webhook`, `mcp_tool`. Terminals `hangup` and `transfer` do not continue.**
- [x] **Step 6: Run the new tests, Pint, Learning log.**

---

### Task 7: Scenario simulator (OpenSpec 5.1–5.4)

**Files:**
- Create: `app/Domain/Flow/Services/FlowGraphWalker.php`
- Modify: `app/Services/FlowSimulator.php`
- Modify: `app/Http/Controllers/Web/FlowTestController.php`
- Modify: `resources/js/Pages/Flows/Builder.jsx`
- Modify: `tests/Unit/Services/FlowSimulatorStubTest.php`
- Create: `tests/Feature/Web/FlowSimulateScenarioTest.php`
- Modify: `tests/Feature/Integration/FlowSimulationIntegrationTest.php` only if the current `===` expression cannot pass against `SharedFlowLogic`; prefer changing the fixture expression to `{{input}} == 1` and recording why

**Interfaces:**
- Consumes: stored graph, scenario `{ digits?: string, speech?: string, variables?: array, mocks?: array }`
- Produces: ordered path; tools mocked; no live MCP/webhook/n8n/HubSpot/ElevenLabs

- [x] **Step 1: Write failing tests: goto visits target; digit `1` follows `config.options['1']`; condition uses `SharedFlowLogic` against scenario variables; mocked MCP success and failure.**

Walker next-step rules must match `FlowExecutor::determineNextStep`:

```php
'condition' => evaluateCondition,
'goto' => config.target ?? next,
'transfer' => null,
default => options[digits] ?? next,
```

- [x] **Step 2: Implement walker + simulator. Keep the existing stub test green or update it to the new mock contract without calling live tools.**
- [x] **Step 3: Change simulate endpoint to accept POST or GET query/body scenario fields. Prefer POST JSON if Inertia/axios already posts elsewhere; if GET is kept, document the query contract in the test.**
- [x] **Step 4: Builder simulate UI collects digits/speech/variables and displays the walked path.**
- [x] **Step 5: Feature tests listed in OpenSpec 5.4. Browser simulate a digit menu. Learning log.**

Existing loop detection currently treats any revisit as infinite. A legitimate `goto` loop must still be bounded by `maxSteps`. Do not remove the max-step guard.

---

### Task 8: Register Call spike (OpenSpec 6.1 only)

**Files:**
- Create: `tests/fixtures/elevenlabs/register-call.twiml.xml`
- Create: `tests/Feature/ElevenLabs/RegisterCallFixtureTest.php`
- Modify: Learning log with the sanitized XML verbs

**Interfaces:**
- Consumes: tenant or env ElevenLabs API key already present locally; a non-production agent id
- Produces: fixture file; knowledge of whether TwiML can resume `/twilio/step`

- [x] **Step 1: Call Register Call from a one-off local command or Tinker only after tests for graph work are independent. Endpoint from ElevenLabs docs:**

`POST https://api.elevenlabs.io/v1/convai/twilio/register-call`

Body: `agent_id`, `from_number`, `to_number`, `direction=inbound`. Header: `xi-api-key`.

Use a non-production agent. Strip secrets and phone numbers before committing the fixture.

- [x] **Step 2: Store sanitized XML in `tests/fixtures/elevenlabs/register-call.twiml.xml`.**
- [x] **Step 3: Write a fixture test that the file is non-empty XML and contains no API key.**
- [x] **Step 4: Record in the Learning log the top-level TwiML verbs actually returned. If the response is not XML, stop Task 9 and update ADR-004. Do not invent `<Connect>`/`<Stream>` attributes.**

If credentials or a reachable agent are missing, mark Task 8 blocked in the Learning log and continue Tasks 6–7 and 10. Do not ship handoff on guessed XML.

---

### Task 9: Voice agent handoff (OpenSpec 6.2–6.5)

**Files:**
- Create: `app/Domain/Voice/Services/VoiceAgentGateway.php`
- Create: `app/Infrastructure/Services/ElevenLabs/ElevenLabsRegisterCallAdapter.php`
- Modify: `app/Providers/AppServiceProvider.php` (bind the port)
- Modify: `app/Application/Flow/Services/FlowExecutor.php` (`voiceAgentStep`)
- Modify: `resources/js/Components/FlowBuilder/flowConfig.js` (`voice_agent` default includes `agent_id: ''`)
- Modify: voice agent properties UI to pick a tenant agent already listed in Settings
- Create: `tests/Feature/Twilio/VoiceAgentRegisterCallTest.php`

**Interfaces:**
- Consumes: `VoiceAgentGateway::registerCall(string $agentId, string $from, string $to, string $direction): string`
- Produces: TwiML identical to the fixture contract; reject missing `agent_id`

- [x] **Step 1: Write a feature test that fakes `VoiceAgentGateway` to return the fixture XML and asserts inbound/step TwiML equals that fixture. Assert no `<Stream>` toward the media worker.**
- [x] **Step 2: Write a test that missing `agent_id` does not call the gateway and does not emit ConversationRelay.**
- [x] **Step 3: Implement the port and adapter with the existing HTTP client and tenant key resolution already used by `ElevenLabsAgentController` (`$tenant->settings()['elevenlabs_api_key']`). Fall back to `config('elevenlabs.api_key')` only if that is already how other runtime ElevenLabs calls work — verify before coding.**
- [x] **Step 4: If the fixture can resume `/twilio/step`, wire continuation. If not, treat `voice_agent` as terminal and say so in the builder node UI.**
- [x] **Step 5: Leave ConversationRelay code in the repo unused by `voice_agent` until Task 10 adds signature validation. Learning log.**

---

### Task 10: Telephony security (OpenSpec 7.1–7.3)

**Files:**
- Modify: `app/Console/Commands/ServeTwilioConversationRelay.php`
- Modify: `media-stream-worker/src/ws-server.ts`
- Modify: `media-stream-worker/src/ws-server.test.ts`
- Create: tests for unsigned handshake rejection
- Modify: webhook SSRF tests from Task 6 if not already covering the OpenSpec scenario

**Interfaces:**
- Consumes: `Twilio\Security\RequestValidator`, public relay URL
- Produces: unsigned sockets closed; worker ignores query-string API keys

- [x] **Step 1: Read Twilio ConversationRelay onboarding: handshake includes `X-Twilio-Signature`; validate with auth token and request URL.**
- [x] **Step 2: Inspect what `textalk/websocket` Server exposes for request headers. If headers are unavailable, record that and implement the smallest adapter that can read them. Do not claim validation exists until a test proves unsigned rejection.**
- [x] **Step 3: Worker uses `process.env` (or existing server secret), ignores `elevenlabs_api_key` query param. Update `ws-server.test.ts`.**
- [x] **Step 4: Run worker tests: `pnpm --dir media-stream-worker test`. Learning log.**

---

### Task 11: Verification gate (OpenSpec 8.1–8.4)

**Files:**
- Modify: `openspec/changes/ivr-architect-refactor/tasks.md` (checkboxes)
- Modify: this plan’s checkboxes and Learning log
- Modify: ADR statuses only after the corresponding behavior is tested

- [x] **Step 1: Run**

```bash
php artisan test --compact tests/Unit/Application/Flow tests/Unit/Domain/Flow tests/Unit/Services tests/Feature/Twilio tests/Feature/Web/FlowBuilderSaveTest.php tests/Feature/Web/FlowTestCallTest.php tests/Feature/Web/FlowSimulateScenarioTest.php tests/Feature/Api/FlowApiTest.php
```

- [x] **Step 2: `vendor/bin/pint --dirty --format agent`**
- [x] **Step 3: `openspec validate ivr-architect-refactor --strict`**
- [x] **Step 4: `pnpm run lint`, `pnpm run type`, React Doctor on changed JS.**
- [x] **Step 5: ECC laravel-verification: `vendor/bin/phpstan analyse` on `app`. Record existing unrelated PHPStan failures separately; do not hide new errors from this change.**
- [x] **Step 6: Do not mark the OpenSpec change complete until graph, simulation, runtime continuity, and Register Call fixture tests pass.**

## Spec coverage

| Spec requirement | Task |
|---|---|
| Architect node catalog + `agent_id` | 2, 4, 9 |
| Functional tools / mocked simulation | 6, 7 |
| Validation before test call | 3 |
| Simulation digit route | 7 |
| Canvas persists runtime edges | 5 |
| Goto visible edge | 5 |
| Explicit start step | 4, 5 |
| Server graph validation | 3 |
| Domain catalog matches runtime | 2 |
| Memory continues | 1, 6 |
| Analyze pass-through | 6 |
| Register Call fixture before handoff | 8, 9 |
| Relay signature + worker secrets | 10 |
| Webhook allowlist | 6 |

## Out of scope (unchanged)

- Rewriting Aron/NORA prompts
- Native ElevenLabs number import
- Twilio Studio/Flex
- Adding `laravel/ai` until a dedicated approved slice resolves the Packagist conflict with `laravel/mcp` `<1.0` (this repo currently locks `laravel/mcp` v0.8.2 via Boost)
- Adding `elevenlabs/elevenlabs-php` until Register Call coverage in that SDK is verified
- Production Media Streams

## Execution handoff

Plan saved to `docs/superpowers/plans/2026-12-29-ivr-architect-refactor.md`. After you confirm, execution starts at Task 0, then Task 1 (failing fixtures). Tasks 2–7 can proceed without the Register Call fixture. Task 9 cannot start until Task 8 captures real TwiML.
