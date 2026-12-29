# IVR capacity feasibility — 500 simultaneous calls

- **Date:** 2026-12-29
- **Status:** Evidence study, not a load-test certificate
- **Scope:** Whether this platform can take 500 simultaneous voice calls plus the Twilio/webhooks and dashboard HTTP traffic those calls generate
- **Rule:** Every current-behavior claim cites a repository file, a local measurement taken on 2026-12-29, or a vendor document. Production host size, Twilio account concurrent-call limits, and live CPS were not inspected.

## Verdict

**500 simultaneous calls is a feasible product target for classic TwiML IVR, and for `voice_agent` only if media stays on Twilio/ElevenLabs after Register Call.**

**The current runtime is not certified for that load.** Several webhook-path operations can exceed Twilio’s 15-second Voice timeout, occupy PHP workers, or write to Meilisearch on every call save. Local Herd cannot absorb 500 concurrent HTTP requests.

Do not start the IVR architect implementation as if capacity were already solved. Capacity gates below belong in front of, or in parallel with, graph work that does not change the live webhook path.

## What “500 simultaneous” means here

Twilio holds call media. Laravel is hit when Twilio POSTs a webhook (`/twilio/inbound`, `/twilio/step`, `/twilio/status`, `/twilio/recording`, `/twilio/consent-callback`). See `routes/web.php:75-84`.

500 simultaneous **calls** is not 500 simultaneous **PHP requests**. Concurrent Laravel load equals overlapping webhooks, not ringing/talking time.

Assumptions used only for order-of-magnitude math, not measured production traffic:

| Symbol | Meaning | Status |
|---|---|---|
| C | 500 simultaneous calls | User requirement |
| W | overlapping webhook requests | Unknown until measured |
| S | IVR steps per call | Unknown; depends on flow |
| D | call duration | Unknown |

If many of the 500 calls hit `llm`, `knowledge`, `webhook`, `mcp_tool`, or `n8n_trigger` together, W approaches the number of PHP workers and then queues. Gather/Say waits happen on Twilio, so those steps are cheap on Laravel.

## Vendor limits (verified)

- Twilio error 31408: Voice call-related HTTP requests have a hard **15-second** upper timeout on the initial response packet. Source: https://www.twilio.com/docs/api/errors/31408 (fetched 2026-12-29).
- Twilio webhook settings docs repeat: hard 15-second upper timeout on call-related HTTP requests. Source: Twilio Docs MCP search hit `https://www.twilio.com/docs/usage/webhooks/webhook-settings`.
- Trial Voice limits (5 concurrent calls, 5-second TwiML fetch) are trial-only and are **not** used as the production budget. Source: https://www.twilio.com/docs/usage/trials/try-out-voice.

Twilio account concurrent-call and CPS limits for this workspace were **not** read. Docs MCP cannot query the account.

## Local measurements (2026-12-29, this Mac / Herd)

These describe the development machine, not production.

| Item | Value | Source |
|---|---|---|
| PHP | 8.3.38, `memory_limit=128M`, OPcache on | `php -i` |
| Laravel | 13.18.0 | `php artisan --version` |
| DB default | `pgsql`, database `voiceai` | `.env` `DB_CONNECTION`, `php artisan tinker` config dump |
| PostgreSQL | 18.7 (Herd), `max_connections=100`, `shared_buffers=128MB` | `psql` |
| Redis | `used_memory_human=16.34M`, `maxmemory=0` (unlimited), 2 clients | `redis-cli INFO` |
| Queue / cache / session locally | redis / redis / redis | `.env` |
| Horizon | inactive | `php artisan horizon:status` |
| Horizon workers | defaults `maxProcesses=1`; `local=3`; `production=10`; `tries=1`; queue `default` only | `config/horizon.php` |
| Herd PHP-FPM 8.3 | `pm=dynamic`, `pm.max_children=20` | Herd `8.3-fpm.conf` |
| Local row counts | tenants 118, flows 7, calls 134, call_logs 101, transcripts 116 | `psql` |
| Local table sizes | calls 176 kB, flows 80 kB, tenants 120 kB; avg flow config ~996 bytes | `psql` |
| Feature webhook test | failed: Meilisearch `127.0.0.1:7700` refused | `WebhookFlowTest::test_inbound_returns_start_step_say` |

Production VPS CPU, RAM, FPM `max_children`, Postgres `max_connections`, and whether Horizon is running in production were **not** inspected.

The September 2026 performance plan assumed `<10 tenants, <100 calls/day, single VPS worker`. Local tenants are already 118. That older assumption is stale for this database.

## Call webhook path (verified)

### Inbound

`WebhookController::inbound`:

1. `resolveTenant()` — JSON lookup `TenantModel::where('settings->twilio_phone_number', $number)` (`WebhookController.php:336-347`).
2. `resolveSpeechLocale()` may call `findByPhoneNumber` again (`WebhookController.php:375-405`).
3. `HandleInboundCall` loads flow by id or phone, loads tenant, inserts/updates the call (`HandleInboundCall.php:24-58`).
4. `usageTracker->incrementCallCount()` may call Stripe `reportUsage` **synchronously** (`UsageTrackingService.php:9-16`).
5. Flow is loaded **again** by id (`WebhookController.php:71`).
6. `FlowExecutor::executeStep` runs the start step.
7. Call is saved again (`WebhookController.php:79`).

`HandleInertiaRequests` is appended to the `web` group (`bootstrap/app.php:32-36`). Twilio routes are in `web.php`, so inbound/step responses still run Inertia sharing, including `loadTranslations()` (`HandleInertiaRequests.php:18-50`). CSRF is excepted for `twilio/*` (`bootstrap/app.php:48-50`). Voice routes have **no** `throttle` except SMS (`routes/web.php:85`).

### Step

`WebhookController::step` (`WebhookController.php:92-166`):

- load call by `call_sid`
- load flow by id
- save call (context)
- `determineNextStep`
- save call (current step)
- `executeStep`
- save call again

That is up to **three** `CallModel` writes per step. `CallModel` uses Scout `Searchable` (`CallModel.php:43`). Local `.env` sets `SCOUT_DRIVER=meilisearch`. `config/scout.php` defaults `SCOUT_QUEUE` to `false`, and `.env` does not set `SCOUT_QUEUE`. Each call save therefore syncs the search index **inline** unless Scout is queued or Meilisearch is unreachable (the feature test failed because Meilisearch was down).

### Status / recording

Status callbacks update the call and may dispatch tenant webhooks, Reverb `CallUpdated`, HubSpot, consumption (`WebhookController.php:177-226`). Recording dispatches `DownloadAndEncryptRecording` and delayed `TranscribeRecording` (`WebhookController.php:241-261`). Those jobs need a live queue worker. Horizon was inactive locally. `composer.json` `dev` uses `queue:listen`, not Horizon.

`WebhookDispatcher` loads **all** active destinations matching the event with no tenant filter (`WebhookDispatcher.php:13-15`). At higher tenant counts that query grows with destination rows.

## Synchronous work on the TwiML path

| Step | What blocks the webhook | Timeout in code |
|---|---|---|
| `llm` | `AiServiceInterface::chat()` | `TwilioAiService` 30s (`TwilioAiService.php:28-30`). `OpenAiService` sets **no** `timeout()` (`OpenAiService.php:23`); retries 429/502/503 up to 3 times with 500 ms sleep (`OpenAiService.php:18-42`). PHP `default_socket_timeout=60`. |
| `knowledge` | OpenAI embedding HTTP, then **loads every tenant chunk** and scores cosine in PHP (`KnowledgeRetrievalService.php:67-95`). Then another `chat()`. Embedding HTTP has no `timeout()` (`OpenAIEmbeddingService.php:26-31`). |
| `webhook` | `Http::timeout(10)` (`FlowExecutor.php:427`) |
| `n8n_trigger` | `Http::timeout(10)` (`FlowExecutor.php:535`) |
| `mcp_tool` | MCP client; timeout only if `config/mcp-servers.php` sets it. Current file has empty `servers` (`config/mcp-servers.php:4-19`). |
| `memory` | Twilio Memory HTTP via `ConversationMemoryService`; store id config key is absent | no hard cap found in the service constructor path |
| `voice_agent` today | ConversationRelay TwiML; media then lives on a local WebSocket process | `ServeTwilioConversationRelay` |

Any of `llm` / `knowledge` can exceed 15 seconds. Three OpenAI attempts can exceed 15 seconds even when each attempt is shorter.

`knowledgeStep` calls `retrieve(tenantId: $flow->id(), ...)` (`FlowExecutor.php:353-358`). That passes the **flow id** into a parameter named tenant id. Capacity impact: the chunk query may scan the wrong key. Correctness impact is separate and must be fixed with a test; it is recorded here because it changes how much knowledge data a webhook loads.

## Database engine, schema, relations, normalization

**Engine:** PostgreSQL is the configured application database locally and in `.env.example`. Tests use SQLite in-memory (`phpunit.xml`). PostgreSQL is the right engine for this workload: concurrent writers, JSON documents, UUID keys, FK integrity. SQLite is not a production option for 500 concurrent calls.

**Core relations (3NF-ish operational model):**

- `tenants` 1—N `users`, `flows`, `calls`, `documents`, `webhook_destinations`, …
- `flows` 1—N `calls`, `flow_versions`, `flow_comments`
- `calls` 1—N `call_logs`, `transcripts`, `call_quality_scores`
- `calls.flow_id` nullable FK; `calls.retry_of_id` self-FK

**Document / JSON columns (intentional denormalization):**

- `flows.config` `json` — IVR graph. Acceptable: the graph is versioned as a document (`flow_versions.config`). Do not split every step into a table unless we need step-level SQL.
- `calls.context` `json` — per-call variables. Acceptable if kept small. Updated on every step.
- `tenants.settings` `json` — Twilio/ElevenLabs secrets and **the inbound phone number**. This is the routing key and is not a first-class column.

**Normalization gaps that affect 500-call routing:**

1. Inbound tenant resolve scans `tenants.settings->>'twilio_phone_number'` with no expression/GIN index. Local `EXPLAIN` is `Seq Scan` (`psql`, 118 tenants).
2. `flows.phone_number` has **no index**. Lookup is `WHERE phone_number = ? AND is_active = true` (`EloquentFlowRepository.php:19-24`). Local `EXPLAIN` is `Seq Scan`.
3. `calls.call_sid` **has** a unique index (`calls_call_sid_unique`). Local `EXPLAIN` still showed Seq Scan because the table has 134 rows; that plan is not evidence the index is missing.
4. JSON types are `json`, not `jsonb`. Fine for document storage; weaker for JSON indexing if we later query inside config/settings.
5. Secrets live in tenant JSON (`twilio_auth_token`, API keys). That is a security/ops issue and also means every tenant row load pulls credentials into the webhook process.

**Indexes that already exist on `calls`:** `(tenant_id, status)`, `(tenant_id, from_number)`, `(tenant_id, to_number)`, `(tenant_id, started_at)`, `(tenant_id, direction)`, unique `call_sid`. These help dashboards more than the webhook hot path. The webhook hot path is `call_sid` (indexed) plus unindexed phone routing.

**Write pattern:** `EloquentCallRepository::save` uses `updateOrCreate` by id (`EloquentCallRepository.php:36-72`). Combined with Scout sync, each step is multiple writes plus search updates.

**Unbounded reads (not the webhook path, but they share the DB):** `findByTenant` loads all calls for a tenant (`EloquentCallRepository.php:27-33`). Dashboard/API load at 500 live calls plus operators listing history can contend with webhook writes. The existing k6 script only hits authenticated list APIs up to 100 VUs (`tests/Load/api-load-test.js`). It does **not** POST Twilio webhooks.

## Memory and process model

- PHP request memory cap: 128M. A `knowledge` step that loads all chunk embeddings into PHP arrays can grow with corpus size. Local knowledge row counts were not required for this study; the algorithm is unbounded by `topK` until after scoring (`searchSimilar` calls `$query->get()` with no limit).
- ConversationRelay: one `textalk/websocket` server loop (`ServeTwilioConversationRelay.php`). Session state is process memory (`ConversationRelayHandler`). 500 concurrent relay sockets on that process is not a designed capacity. ADR-004 already moves `voice_agent` off this brain.
- Horizon worker memory default 128 (`config/horizon.php`). Recording download/encrypt/transcribe jobs can exceed that; production job memory was not measured.
- Redis `maxmemory=0` locally: no eviction cap. Fine for development; production Redis sizing was not inspected.

## Traffic sketch for 500 simultaneous calls

Until a webhook load test exists, treat these as **bounds**, not measurements.

**Lower bound (classic DTMF IVR, cheap steps):** Laravel work is a few indexed/primary-key queries per step. 500 calls can be feasible on a properly sized FPM + Postgres pool **after** phone indexes, Scout off the request, and Stripe off inbound.

**Upper bound (500 calls simultaneously inside `llm` or `knowledge`):** 500 PHP workers blocked on external HTTP, each holding a Postgres connection. Local Herd dies at 20 FPM children. Local Postgres accepts 100 connections. Horizon production config allows 10 queue processes, which is a separate pool.

**Connection budget (must be sized on the real host):**

`FPM children + Horizon processes + Reverb + scheduler + admin < Postgres max_connections`

Local: 20 FPM + 0 Horizon (inactive) already sits under 100, but 20 concurrent webhooks is the local ceiling.

**Status callbacks:** Twilio may POST several status events per call. 500 calls completing together can enqueue HubSpot + recording + transcription + tenant webhooks. Horizon `tries=1` (`config/horizon.php:209`) means a transient failure is not retried by the supervisor default.

## What already fits

- PostgreSQL + Redis locally.
- `calls.call_sid` unique index for step lookup.
- Side effects after hangup already have jobs (`DownloadAndEncryptRecording`, `TranscribeRecording`, `SyncCallToHubSpotJob`, `DispatchWebhookJob`).
- HTTP Twilio signature validation exists (`ValidateTwilioRequest`).
- Horizon is installed; it is the right worker for post-call jobs, not for TwiML.

## Blockers before claiming 500 simultaneous calls

1. **No Twilio webhook load test.** k6 script is dashboard API only, max 100 VUs.
2. **LLM/knowledge/OpenAI timeouts** can exceed 15 seconds; OpenAI chat retries.
3. **Stripe `reportUsage` on inbound** when a valid subscription exists.
4. **Scout/Meilisearch sync on every `CallModel` save**, queueing off by default.
5. **Unindexed inbound routing** on `flows.phone_number` and `tenants.settings->twilio_phone_number`.
6. **Repeated flow/tenant/call loads and triple call saves** on the step path.
7. **Inertia middleware and translation load** on Twilio `web` routes.
8. **Knowledge retrieval loads all chunks** and scores in PHP.
9. **Horizon inactive locally**; production worker state unverified; default `tries=1`.
10. **PHP-FPM / Postgres / Redis production sizes unknown.** Local FPM max 20.
11. **ConversationRelay / media worker** are not a 500-socket design.
12. **Twilio and ElevenLabs account concurrency** unverified.

## Capacity gates (must land before or with live architect traffic)

These are engineering prerequisites. They are not done in this study.

1. Move Twilio voice routes off Inertia/session work, or prove the cost is negligible under load.
2. Queue or disable Scout sync on the call write path (`SCOUT_QUEUE=true` is the Laravel-documented switch; confirm with a test).
3. Queue Stripe usage reporting off inbound.
4. Add a unique/indexed phone routing key: `flows.phone_number` and a first-class tenant phone column or expression index. Keep JSON settings for non-routing config.
5. Load the flow once per webhook; one call save per step transition.
6. Cap every outbound webhook HTTP call well under 15 seconds; remove unbounded retries on the TwiML path.
7. Replace in-PHP full-corpus knowledge scan with a bounded retrieval plan before knowledge nodes are used at this volume.
8. Size FPM, Postgres connections, Redis, and Horizon for the real host; run Horizon in production.
9. Add a k6 (or equivalent) script that POSTs signed `/twilio/inbound` and `/twilio/step` at a concurrency derived from 500 calls.
10. Keep classic IVR on TwiML. Use Register Call for agents so 500 conversations are not 500 local relay sockets.

## Impact on the IVR architect plan

Graph, validation, canvas persistence, and mocked simulation can proceed: they are not the 500-call media path.

Live runtime changes (`memory` continuity, webhook allowlist, Register Call) must keep the webhook under 15 seconds and must not add synchronous third-party work.

Horizon stays on post-call jobs. It does not execute the architect graph.

## Unverified

- Production deployment topology and process counts
- Twilio account concurrent calls / CPS
- ElevenLabs concurrent conversation limits
- Real p95 latency of inbound/step on production data volumes
- Whether production `.env` sets `SCOUT_QUEUE`
- Live Twilio statusCallback configuration on purchased numbers (`FlowController::test` sets it for test calls only)

## Sources

- Repo: files cited above
- Local commands: `php -i`, `psql`, `redis-cli`, `php artisan horizon:status`, Herd FPM conf, PHPUnit webhook test
- Twilio: error 31408; webhook settings timeout text from Docs MCP
- Laravel Horizon: requires Redis queues (`https://laravel.com/docs/horizon`)
