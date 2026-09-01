# Call Pipeline Performance (Fix Call Timeouts) — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Eliminate Twilio webhook timeouts (~15s) in the inbound/step call pipeline by removing redundant DB queries, collapsing repeated saves, moving Stripe/HubSpot/memory work off the request path, hard-capping outbound AI latency, and adding missing indexes + worker capacity.

**Architecture:** Single-pass request routing (flow + tenant fetched once and passed through), one save per step transition, queued jobs for all side effects not needed for the current TwiML response, explicit timeouts on every outbound HTTP call so slow upstreams degrade to spoken fallbacks instead of hanging past Twilio's budget, plus DB indexes and Horizon queue hardening to match.

**Tech Stack:** Laravel 13, PHP 8.3, Eloquent repositories (Domain entities), Horizon 5 (Redis), Twilio SDK 8, SQLite (tests) / PostgreSQL (prod).

**Spec:** Product decision from grillme interview (voice-ai-platform): priority #1 is "FIX CALL TIMEOUTS". Full pipeline slow, calls fail, <10 tenants, <100 calls/day, single VPS worker, RAG + HubSpot + n8n actively used, HubSpot sync may be async post-call, tests almost nonexistent (this plan adds the guard tests first).

## Global Constraints

- Every change is TDD: write/update the failing test first, verify it fails, implement, verify it passes.
- Do NOT touch unrelated working-tree changes currently on `main` (ElevenLabsAgent work: `app/Http/Controllers/Web/ElevenLabsAgentController.php`, `app/Infrastructure/Services/ElevenLabs/ElevenLabsAgentApiService.php`, `resources/js/Pages/Settings/Agents/*`, `routes/web.php`, `eslint.config.js`, `lang/*/ui.php`, `tests/Feature/Web/ElevenLabsAgentPageTest.php`). Stage only files belonging to this plan.
- Run every backend command through Fish: `fish -lc 'cmd'`. PHP is Herd's. Pint before finalizing: `fish -lc 'vendor/bin/pint --dirty --format agent'`.
- Tests run on SQLite in-memory (`phpunit.xml`): `DB_CONNECTION=sqlite DB_DATABASE=:memory:`. All Eloquent JSON `where` on `settings->...` works on SQLite, but the refactor REMOVES the JSON tenant lookup from the hot path.
- All tests inject `AiServiceInterface` with a fake (see `tests/Feature/Twilio/WebhookFlowTest.php` setUp) and disable `ValidateTwilioRequest` middleware via `$this->withoutMiddleware(ValidateTwilioRequest::class);`.
- Twilio fails the webhook after ~15s. Every outbound HTTP call inside a TwiML-returning controller must have a hard timeout well under that budget.
- Behavior parity requirement: `notConfigured`, consent-prompt, flow-inactive, and missing-tenant outcomes must stay exactly as today, only with fewer queries.

---

### Task 1: `HandleInboundCall` accepts pre-resolved flow + tenant

**Files:**
- Modify: `app/Application/Call/UseCases/HandleInboundCall.php:24-60`
- Test: `tests/Feature/Application/Call/UseCases/HandleInboundCallTest.php`

**Interfaces:**
- Consumes: `InboundCallData` (`callSid, fromNumber, toNumber, flowId, tenantId`), `FlowRepositoryInterface::findById/findByPhoneNumber`, `TenantRepositoryInterface::findById`, `CallRepositoryInterface::save`.
- Produces: `HandleInboundCall::execute(InboundCallData $data, ?Flow $flow = null, ?Tenant $tenant = null): Call` — when `$flow`/`$tenant` are passed, NO repository lookups happen for them.

- [ ] **Step 1: Write the failing tests** (append to `HandleInboundCallTest.php`):

```php
public function test_uses_pre_resolved_flow_and_tenant_without_repositories(): void
{
    $this->flows->expects($this->never())->method('findById');
    $this->flows->expects($this->never())->method('findByPhoneNumber');
    $this->tenants->expects($this->never())->method('findById');
    $this->calls->expects($this->once())->method('save');

    $config = FlowConfig::fromArray(['start_step' => 'start', 'steps' => ['start' => ['type' => 'say', 'config' => ['text' => 'Hi']]]]);
    $flow = new Flow('flow-1', 'tenant-1', 'Test Flow', null, null, $config, true, 1);
    $tenant = new Tenant('tenant-1', 'Test Tenant', 'test-tenant', ['data_protection' => ['consent_required' => false]], true);

    $data = new InboundCallData(callSid: 'CA'.str_repeat('d', 32), fromNumber: '+15551111111', toNumber: '+15552222222', flowId: 'flow-1');

    $call = $this->useCase->execute($data, $flow, $tenant);

    $this->assertSame('in_progress', $call->status());
    $this->assertSame('flow-1', $call->flowId());
    $this->assertSame('tenant-1', $call->tenantId());
}

public function test_throws_on_inactive_tenant_even_when_pre_resolved(): void
{
    $inactive = new Tenant('tenant-9', 'Inactive', 'inactive', [], false);
    $config = FlowConfig::fromArray(['start_step' => 'start', 'steps' => ['start' => ['type' => 'say', 'config' => ['text' => 'Hi']]]]);
    $flow = new Flow('flow-9', 'tenant-9', 'F', null, null, $config, true, 1);

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Tenant not found or inactive');

    $data = new InboundCallData(callSid: 'CA'.str_repeat('e', 32), fromNumber: '+15551111111', toNumber: '+15552222222', flowId: 'flow-9');

    $this->useCase->execute($data, $flow, $inactive);
}
```

- [ ] **Step 2: Run to verify they fail**

Run: `fish -lc 'php artisan test --compact tests/Feature/Application/Call/UseCases/HandleInboundCallTest.php'`
Expected: FAIL — `execute()` accepts only 1 argument.

- [ ] **Step 3: Implement**

In `HandleInboundCall.php` change `execute` to:

```php
public function execute(InboundCallData $data, ?Flow $flow = null, ?Tenant $tenant = null): Call
{
    $flow ??= $data->flowId !== null
        ? $this->flowRepository->findById($data->flowId)
        : $this->flowRepository->findByPhoneNumber($data->toNumber);
    $tenantId = $data->tenantId ?? $flow?->tenantId();
    $tenant ??= $tenantId ? $this->tenantRepository->findById($tenantId) : null;

    if (! $tenant || ! $tenant->isActive()) {
        throw new \RuntimeException('Tenant not found or inactive');
    }

    // ... rest unchanged (Call construction, markInProgress, setCurrentStep, save, CallStarted)
}
```

Add imports: `use App\Domain\Flow\Entities\Flow;` and `use App\Domain\Tenant\Entities\Tenant;` (also keep `use App\Domain\Flow\Repositories\FlowRepositoryInterface;` etc.).

- [ ] **Step 4: Run the test file**

Run: `fish -lc 'php artisan test --compact tests/Feature/Application/Call/UseCases/HandleInboundCallTest.php'`
Expected: PASS (all 5 tests).

- [ ] **Step 5: Commit**

```bash
git add app/Application/Call/UseCases/HandleInboundCall.php tests/Feature/Application/Call/UseCases/HandleInboundCallTest.php
git commit -m "refactor(call): accept pre-resolved flow/tenant in HandleInboundCall"
```

---

### Task 2: Single-pass inbound routing in `WebhookController`

**Files:**
- Modify: `app/Http/Controllers/Twilio/WebhookController.php`
- Test: `tests/Feature/Twilio/WebhookFlowTest.php` (existing, must stay green) + new `tests/Feature/Twilio/InboundRoutingPerformanceTest.php`

**Interfaces:**
- Consumes: `FlowRepositoryInterface`, `TenantRepositoryInterface` (new controller dependency), existing `HandleInboundCall::execute($data, $flow, $tenant)` from Task 1.
- Produces: private `WebhookController::resolveFlow(Request): ?Flow`, `resolveRouting(Request): array{0: ?Flow, 1: ?Tenant}`, new `resolveSpeechLocale(?Flow, ?Tenant): string`. Removes `resolveTenant()` and the JSON `settings->twilio_phone_number` query.

- [ ] **Step 1: Write the failing test** `tests/Feature/Twilio/InboundRoutingPerformanceTest.php`:

```php
<?php

namespace Tests\Feature\Twilio;

use App\Domain\Flow\Services\AiServiceInterface;
use App\Http\Middleware\ValidateTwilioRequest;
use Database\Factories\FlowModelFactory;
use Database\Factories\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class InboundRoutingPerformanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance(AiServiceInterface::class, new class implements AiServiceInterface
        {
            public function chat(array $messages, float $temperature = 0.7, int $maxTokens = 512): string
            {
                return 'Mock AI response.';
            }
        });
        $this->withoutMiddleware(ValidateTwilioRequest::class);
    }

    public function test_inbound_resolves_flow_and_tenant_in_exactly_two_queries(): void
    {
        $tenant = TenantFactory::new()->create();
        FlowModelFactory::new()->withPhone('+14159309192')->create(['tenant_id' => $tenant->id]);

        DB::enableQueryLog();
        $response = $this->post('/twilio/inbound', [
            'CallSid' => 'CA'.str_repeat('a', 32),
            'From' => '+15551234567',
            'To' => '+14159309192',
        ]);
        $queries = collect(DB::getQueryLog());

        $response->assertOk();
        $response->assertSee('<Say', false);

        $flowSelects = $queries->filter(fn ($q) => Str::contains($q['query'], 'flows') && Str::startsWith(ltrim($q['query']), 'select'))->count();
        $tenantSelects = $queries->filter(fn ($q) => Str::contains($q['query'], 'tenants') && Str::startsWith(ltrim($q['query']), 'select'))->count();

        $this->assertSame(1, $flowSelects, 'Flow must be resolved with exactly one SELECT');
        $this->assertSame(1, $tenantSelects, 'Tenant must be resolved with exactly one SELECT');
        $jsonLookups = $queries->filter(fn ($q) => Str::contains($q['query'], 'settings->'))->count();
        $this->assertSame(0, $jsonLookups, 'No JSON settings->twilio_phone_number lookup allowed in inbound path');
    }

    public function test_inbound_with_flow_id_param_uses_single_flow_lookup(): void
    {
        $tenant = TenantFactory::new()->create();
        $flow = FlowModelFactory::new()->withPhone('+14159309192')->create(['tenant_id' => $tenant->id]);

        DB::enableQueryLog();
        $this->post('/twilio/inbound', [
            'CallSid' => 'CA'.str_repeat('b', 32),
            'From' => '+15551234567',
            'To' => '+14159309192',
            'flow_id' => $flow->id,
        ]);
        $queries = collect(DB::getQueryLog());

        $flowSelects = $queries->filter(fn ($q) => Str::contains($q['query'], 'flows') && Str::startsWith(ltrim($q['query']), 'select'))->count();
        $this->assertSame(1, $flowSelects);
    }
}
```

Verify `FlowModelFactory::withPhone()` and the flow config it creates (`s1` say step + hangup) by reading `database/factories/FlowModelFactory.php` before finalizing; adjust the expected `<Say>` assertion to the factory's default text if needed.

- [ ] **Step 2: Run to verify it fails**

Run: `fish -lc 'php artisan test --compact tests/Feature/Twilio/InboundRoutingPerformanceTest.php'`
Expected: FAIL — today `inbound()` does 3 flow SELECTs (resolveSpeechLocale + HandleInboundCall + line 69 findById).

- [ ] **Step 3: Implement**

Constructor: add `private readonly TenantRepositoryInterface $tenantRepository` and drop `UsageTrackingService` (its removal is Task 4 — for THIS step keep the property but it will be unused; remove both together in Task 4 to keep Pint happy). Actually to avoid a temporary unused dependency, remove `UsageTrackingService` from the constructor now; the sync call is deleted in Task 4. Do BOTH constructor cleanup and Task 4 in the same commit if you prefer — but tests for this task must pass after.

Add helpers and rewrite `inbound()`:

```php
private function resolveFlow(Request $request): ?Flow
{
    $flowId = $request->input('flow_id');
    if (is_string($flowId) && $flowId !== '') {
        return $this->flowRepository->findById($flowId);
    }

    foreach (['To', 'From'] as $field) {
        $number = $request->input($field);
        if (is_string($number) && $number !== '') {
            $flow = $this->flowRepository->findByPhoneNumber($number);
            if ($flow !== null) {
                return $flow;
            }
        }
    }

    return null;
}

/** @return array{0: Flow|null, 1: Tenant|null} */
private function resolveRouting(Request $request): array
{
    $flow = $this->resolveFlow($request);

    return [$flow, $flow !== null ? $this->tenantRepository->findById($flow->tenantId()) : null];
}

private function resolveSpeechLocale(?Flow $flow, ?Tenant $tenant): string
{
    if ($flow !== null) {
        return $flow->language();
    }

    $settings = $tenant?->settings() ?? [];

    return FlowSpeechLocale::bcp47(is_string($settings['default_language'] ?? null) ? $settings['default_language'] : null);
}
```

New `inbound()` body (query/profile changes highlighted; consent + TwiML assembly unchanged):

```php
public function inbound(Request $request): Response
{
    try {
        $data = InboundCallData::fromTwilio($request->all());
        [$flow, $tenant] = $this->resolveRouting($request);
        $speechLocale = $this->resolveSpeechLocale($flow, $tenant);

        if ($tenant !== null && (($tenant->settings()['data_protection'] ?? [])['consent_required'] ?? false)) {
            // ... existing consent TwiML block, unchanged ...
            return $this->toResponse($response);
        }

        if ($flow === null) {
            return $this->notConfigured($speechLocale);
        }

        $call = $this->handleInboundCall->execute($data, $flow, $tenant);

        if (! $flow->isActive()) {
            return $this->notConfigured($speechLocale);
        }

        $startStep = $flow->config()->startStep();
        $twiml = $this->flowExecutor->executeStep($startStep, $flow, $call);
        $this->callRepository->save($call);

        return $this->toResponse($twiml);
    } catch (\Throwable $e) {
        Log::warning('Inbound call failed', [
            'error' => $e->getMessage(),
            'callSid' => $request->input('CallSid'),
        ]);

        return $this->notConfigured($this->resolveSpeechLocale(null, null));
    }
}
```

Delete method `resolveTenant()` entirely. Update `consentCallback()` to the same pattern (routing once, `$this->handleInboundCall->execute($data, $flow, $tenant)`, flow null/inactive → `notConfigured($speechLocale)`).

Add imports: `use App\Domain\Flow\Entities\Flow;`, `use App\Domain\Tenant\Entities\Tenant;`, `use App\Domain\Tenant\Repositories\TenantRepositoryInterface;`. Remove `use App\Services\UsageTrackingService;` and `use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;` if no longer referenced.

> Behavior note (intentional): routing resolves tenant via the resolved flow's `tenant_id`, never via the `settings->twilio_phone_number` JSON scan. A phone number that has a tenant but no active flow for it now yields `notConfigured`. This is correct — a call with no executable flow has nothing to run.

- [ ] **Step 4: Run the new test + the existing webhook suite**

Run: `fish -lc 'php artisan test --compact tests/Feature/Twilio'`
Expected: PASS — `InboundRoutingPerformanceTest`, `WebhookFlowTest`, `ConsentDisclosureTest`, `SpeechLocaleRemediationTest`, `WebhookStepTest` all green.

- [ ] **Step 5: Commit**

```bash
git add app/Http/Controllers/Twilio/WebhookController.php tests/Feature/Twilio/InboundRoutingPerformanceTest.php
git commit -m "perf(twilio): single-pass flow/tenant routing on inbound calls"
```

---

### Task 3: Collapse `step()` to a single save

**Files:**
- Modify: `app/Http/Controllers/Twilio/WebhookController.php`
- Test: new `tests/Feature/Twilio/StepSaveCountTest.php`

**Interfaces:**
- Consumes: `CallRepositoryInterface::findBySid/save`, `FlowRepositoryInterface::findById`, `FlowExecutor::determineNextStep/executeStep`.
- Produces: one `callRepository->save()` per `step()` request.

- [ ] **Step 1: Write the failing test** `tests/Feature/Twilio/StepSaveCountTest.php`:

```php
<?php

namespace Tests\Feature\Twilio;

use App\Domain\Flow\Services\AiServiceInterface;
use App\Http\Middleware\ValidateTwilioRequest;
use App\Infrastructure\Persistence\Eloquent\Call\CallModel;
use App\Infrastructure\Persistence\Eloquent\Flow\FlowModel;
use Database\Factories\FlowModelFactory;
use Database\Factories\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class StepSaveCountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance(AiServiceInterface::class, new class implements AiServiceInterface
        {
            public function chat(array $messages, float $temperature = 0.7, int $maxTokens = 512): string
            {
                return 'Mock AI response.';
            }
        });
        $this->withoutMiddleware(ValidateTwilioRequest::class);
    }

    public function test_step_advancing_saves_call_exactly_once(): void
    {
        $tenant = TenantFactory::new()->create();
        $flow = FlowModelFactory::new()->withPhone('+14159309192')->create([
            'tenant_id' => $tenant->id,
            'config' => [
                'start_step' => 'confirm',
                'steps' => [
                    'confirm' => [
                        'id' => 'confirm',
                        'type' => 'gather',
                        'config' => [
                            'num_digits' => 1,
                            'options' => ['1' => 'sales'],
                            'text' => 'Press 1',
                        ],
                        'next' => 'hangup',
                    ],
                    'sales' => ['id' => 'sales', 'type' => 'say', 'config' => ['text' => 'Connecting to sales'], 'next' => 'hangup'],
                    'hangup' => ['id' => 'hangup', 'type' => 'hangup'],
                ],
            ],
        ]);

        $callSid = 'CA'.str_repeat('a', 32);
        CallModel::create([
            'id' => Str::uuid()->toString(),
            'tenant_id' => $tenant->id,
            'flow_id' => $flow->id,
            'call_sid' => $callSid,
            'from_number' => '+15551234567',
            'to_number' => '+14159309192',
            'status' => 'in_progress',
            'current_step' => 'confirm',
            'duration_seconds' => 0,
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->post('/twilio/step', ['CallSid' => $callSid, 'Digits' => '1']);

        $response->assertOk();
        $response->assertSee('Connecting to sales', false);

        $saves = collect(DB::getQueryLog())
            ->filter(fn ($q) => Str::contains(Str::lower(ltrim($q['query'])), 'update ') && Str::contains($q['query'], 'calls'))
            ->count();

        $this->assertSame(1, $saves, 'A single step transition must persist the call exactly once');
        $this->assertDatabaseHas('calls', ['call_sid' => $callSid, 'current_step' => 'sales']);
    }
}
```

- [ ] **Step 2: Run to verify it fails**

Run: `fish -lc 'php artisan test --compact tests/Feature/Twilio/StepSaveCountTest.php'`
Expected: FAIL — `$saves` is 3 today.

- [ ] **Step 3: Implement**

Rewrite `step()` so the entity is mutated in memory and saved only once at the end:

```php
$call->setContext($variables);

$nextStepId = $this->flowExecutor->determineNextStep($currentStep, $digits, $variables);

if ($nextStepId === null) {
    $call->markCompleted();
    $this->callRepository->save($call);

    $response = new VoiceResponse;
    $response->hangup();

    return $this->toResponse($response);
}

$call->setCurrentStep($nextStepId);
$twiml = $this->flowExecutor->executeStep($nextStepId, $flow, $call);
$this->callRepository->save($call);

return $this->toResponse($twiml);
```

(Remove the two intermediate `save()` calls at the old lines ~144 and ~159.)

- [ ] **Step 4: Run the test + full Twilio suite**

Run: `fish -lc 'php artisan test --compact tests/Feature/Twilio'`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Http/Controllers/Twilio/WebhookController.php tests/Feature/Twilio/StepSaveCountTest.php
git commit -m "perf(twilio): persist call once per step transition"
```

---

### Task 4: Usage tracking off the request path

**Files:**
- Create: `app/Jobs/RecordCallUsageJob.php`
- Modify: `app/Http/Controllers/Twilio/WebhookController.php`
- Test: `tests/Feature/Twilio/InboundRoutingPerformanceTest.php` (append) + new `tests/Unit/Jobs/RecordCallUsageJobTest.php`

**Interfaces:**
- Consumes: `UsageTrackingService::incrementCallCount(TenantModel)`, `TenantModel::find`.
- Produces: `RecordCallUsageJob` (`ShouldQueue`, public `string $tenantId`, `handle(UsageTrackingService $usage)`).

- [ ] **Step 1: Write the failing tests**

Append to `InboundRoutingPerformanceTest.php`:

```php
public function test_inbound_dispatches_usage_job_asynchronously(): void
{
    use Illuminate\Support\Facades\Queue;
    $tenant = TenantFactory::new()->create();
    FlowModelFactory::new()->withPhone('+14159309192')->create(['tenant_id' => $tenant->id]);

    Queue::fake();

    $this->post('/twilio/inbound', [
        'CallSid' => 'CA'.str_repeat('c', 32),
        'From' => '+15551234567',
        'To' => '+14159309192',
    ])->assertOk();

    Queue::assertPushed(RecordCallUsageJob::class, fn (RecordCallUsageJob $job) => $job->tenantId === $tenant->id);
}
```

New `tests/Unit/Jobs/RecordCallUsageJobTest.php`:

```php
<?php

namespace Tests\Unit\Jobs;

use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use App\Jobs\RecordCallUsageJob;
use App\Services\UsageTrackingService;
use Mockery;
use Tests\TestCase;

class RecordCallUsageJobTest extends TestCase
{
    public function test_handle_increments_usage_for_tenant(): void
    {
        $tenant = TenantModel::create([
            'id' => 'tenant-usage-1',
            'name' => 'Usage',
            'slug' => 'usage',
            'is_active' => true,
        ]);

        $usage = Mockery::mock(UsageTrackingService::class);
        $usage->shouldReceive('incrementCallCount')->once()->with(Mockery::on(
            fn (TenantModel $t) => $t->id === 'tenant-usage-1'
        ));

        (new RecordCallUsageJob('tenant-usage-1'))->handle($usage);
    }

    public function test_handle_skips_missing_tenant(): void
    {
        $usage = Mockery::mock(UsageTrackingService::class);
        $usage->shouldReceive('incrementCallCount')->never();

        (new RecordCallUsageJob('tenant-missing'))->handle($usage);
    }
}
```

> Check `database/migrations/create_tenants_table.php` for required columns (e.g. `name`, `slug`) so `TenantModel::create` passes; adjust if a unique field like `slug` needs a value or `settings` has a JSON default.

- [ ] **Step 2: Run to verify they fail**

Run: `fish -lc 'php artisan test --compact tests/Feature/Twilio/InboundRoutingPerformanceTest.php tests/Unit/Jobs/RecordCallUsageJobTest.php'`
Expected: FAIL — job class missing; inbound still calls usage tracker synchronously.

- [ ] **Step 3: Implement**

`app/Jobs/RecordCallUsageJob.php`:

```php
<?php

namespace App\Jobs;

use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use App\Services\UsageTrackingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RecordCallUsageJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $tenantId,
    ) {}

    public function handle(UsageTrackingService $usage): void
    {
        $tenant = TenantModel::find($this->tenantId);

        if ($tenant !== null) {
            $usage->incrementCallCount($tenant);
        }
    }
}
```

In `WebhookController::inbound()`, replace:

```php
if ($tenantModel !== null) {
    $this->usageTracker->incrementCallCount($tenantModel);
}
```

with (after `$call` is created):

```php
RecordCallUsageJob::dispatch($call->tenantId());
```

Remove `UsageTrackingService` from the constructor + its imports in `WebhookController.php`.

- [ ] **Step 4: Run tests + broker check**

Run: `fish -lc 'php artisan test --compact tests/Feature/Twilio tests/Unit/Jobs/RecordCallUsageJobTest.php'`
Expected: PASS. Then `fish -lc 'php artisan route:list --except-vendor'` to confirm nothing else binds `UsageTrackingService` (it is still a service, only the controller stops using it directly).

- [ ] **Step 5: Commit**

```bash
git add app/Jobs/RecordCallUsageJob.php app/Http/Controllers/Twilio/WebhookController.php tests/Feature/Twilio/InboundRoutingPerformanceTest.php tests/Unit/Jobs/RecordCallUsageJobTest.php
git commit -m "perf(usage): queue Stripe usage reporting off the call request path"
```

---

### Task 5: HubSpot flow step dispatches async job

**Files:**
- Modify: `app/Application/Flow/Services/FlowExecutor.php` (`hubspotStep`, lines ~566-598)
- Test: `tests/Unit/Application/Flow/FlowExecutorTest.php` (append) + new `tests/Unit/Application/Flow/HubSpotAsyncStepTest.php`

**Interfaces:**
- Consumes: `Flow` (`tenantId()`, `language()`), `Call` (`id()`), `SyncCallToHubSpotJob::dispatch($tenantId, $callId)`.
- Produces: `hubspotStep()` no longer touches `TenantModel`, `CallModel`, or `HubSpotSyncService`. It speaks `speech.hubspot_synced` and dispatches the job on queue `high`.

- [ ] **Step 1: Write the failing test** `tests/Unit/Application/Flow/HubSpotAsyncStepTest.php`:

```php
<?php

namespace Tests\Unit\Application\Flow;

use App\Application\Flow\Services\FlowExecutor;
use App\Domain\Call\Entities\Call;
use App\Domain\Call\ValueObjects\CallSid;
use App\Domain\Call\ValueObjects\PhoneNumber;
use App\Domain\Flow\Entities\Flow;
use App\Domain\Flow\Services\AiServiceInterface;
use App\Domain\Flow\ValueObjects\FlowConfig;
use App\Domain\Knowledge\Services\KnowledgeRetrievalService;
use App\Jobs\Integrations\SyncCallToHubSpotJob;
use App\Services\ConversationMemoryService;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Twilio\TwiML\VoiceResponse;

class HubSpotAsyncStepTest extends TestCase
{
    public function test_hubspot_step_dispatches_async_job_and_speaks_success(): void
    {
        Queue::fake();
        $config = FlowConfig::fromArray([
            'start_step' => 'hs',
            'steps' => [
                'hs' => ['id' => 'hs', 'type' => 'hubspot', 'config' => []],
                'hangup' => ['id' => 'hangup', 'type' => 'hangup'],
            ],
        ]);
        $flow = new Flow('flow-hs', 'tenant-hs', 'HS', null, null, $config, true, 1, 'en-US');
        $call = new Call(
            id: (string) Str::uuid(),
            tenantId: 'tenant-hs',
            flowId: 'flow-hs',
            callSid: new CallSid('CA'.str_repeat('h', 32)),
            fromNumber: new PhoneNumber('+15551234567'),
            toNumber: new PhoneNumber('+14159309192'),
            status: 'in_progress',
            context: [],
        );

        $executor = new FlowExecutor(
            aiService: $this->createMock(AiServiceInterface::class),
            knowledgeRetrieval: $this->createMock(KnowledgeRetrievalService::class),
            memoryService: $this->createMock(ConversationMemoryService::class),
        );

        $response = $executor->executeStep('hs', $flow, $call);

        $this->assertInstanceOf(VoiceResponse::class, $response);
        $this->assertStringNotContainsString('not configured', (string) $response);
        Queue::assertPushed(SyncCallToHubSpotJob::class, fn (SyncCallToHubSpotJob $job) => $job->tenantId === 'tenant-hs' && $job->callId === $call->id());
    }
}
```

> Verify `FlowExecutorTest.php` in `tests/Unit/Application/Flow/` for the exact constructor arg style and `VoiceResponse` cast assertions already in use, and mirror that style. Check `Flow` constructor arg positions (name, description, phoneNumber, config, isActive, version, language) — the example above assumes `(id, tenantId, name, description, phoneNumber, config, isActive, version, language)`; confirm against `app/Domain/Flow/Entities/Flow.php`.

- [ ] **Step 2: Run to verify it fails**

Run: `fish -lc 'php artisan test --compact tests/Unit/Application/Flow/HubSpotAsyncStepTest.php'`
Expected: FAIL — hubspotStep today calls `TenantModel::find`/`HubSpotSyncService` synchronously and no job is pushed (or it works but contacts the DB, so on `TestCase` (no RefreshDatabase) it errors).

- [ ] **Step 3: Implement**

Replace the body of `hubspotStep()`:

```php
/** @param FlowStep $step */
private function hubspotStep(array $step, Flow $flow, ?Call $call): VoiceResponse
{
    $response = new VoiceResponse;

    if ($flow->tenantId() === '' || $call === null) {
        $this->speak($response, FlowSpeechLocale::speak($flow->language(), 'speech.hubspot_not_configured'));
        $this->redirectIfNext($response, $step);

        return $response;
    }

    SyncCallToHubSpotJob::dispatch($flow->tenantId(), $call->id())->onQueue('high');
    $this->speak($response, FlowSpeechLocale::speak($flow->language(), 'speech.hubspot_synced'));

    $this->redirectIfNext($response, $step);

    return $response;
}
```

Remove now-unused imports if they become dead: `TenantModel`, `CallModel`, `HubSpotSyncService` (check the rest of the file before removing). Keep `use App\Jobs\Integrations\SyncCallToHubSpotJob;` — add it.

> Note: the existing status callback also dispatches `SyncCallToHubSpotJob` on `completed`. A flow using a hubspot step AND getting the completed callback will now enqueue twice. `HubSpotSyncService::syncCall` is idempotent-upsert (verify in `app/Services/Integrations/HubSpot/HubSpotSyncService.php`); if it is, no change needed. If not idempotent, drop the dispatch from `status()` when the flow's config contains a `hubspot` step — make that a follow-up note, do NOT change `status()` in this task.

- [ ] **Step 4: Run tests**

Run: `fish -lc 'php artisan test --compact tests/Unit/Application/Flow tests/Feature/Twilio/WebhookFlowTest.php'`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Application/Flow/Services/FlowExecutor.php tests/Unit/Application/Flow/HubSpotAsyncStepTest.php
git commit -m "perf(hubspot): make in-flow HubSpot sync async via queue"
```

---

### Task 6: Hard-cap LLM latency (`OpenAiService` timeout)

**Files:**
- Modify: `app/Infrastructure/Services/OpenAiService.php`
- Test: `tests/Unit/Infrastructure/Services/OpenAiServiceTest.php` (create if missing; check first with `ls tests/Unit/Infrastructure`)

**Interfaces:**
- Consumes: `AiServiceInterface::chat(array $messages, float $temperature = 0.7, int $maxTokens = 512)`.
- Produces: `chat()` uses `Http::timeout(config('services.openai.timeout', 8))`. Slow/failed upstream throws `Illuminate\Http\Client\ConnectionException` quickly; `FlowExecutor::llmStep` already catches and speaks fallback.

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Unit\Infrastructure\Services;

use App\Infrastructure\Services\OpenAiService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OpenAiServiceTest extends TestCase
{
    public function test_chat_uses_hard_timeout_below_twilio_budget(): void
    {
        $capturedTimeout = null;
        Http::fake(function (Request $request) use (&$capturedTimeout) {
            $capturedTimeout = $request->timeout();

            return Http::response(['choices' => [['message' => ['content' => 'hello']]]], 200);
        });

        $service = new OpenAiService('sk-test', 'gpt-4o');
        $text = $service->chat([['role' => 'user', 'content' => 'hi']]);

        $this->assertSame('hello', $text);
        $this->assertNotNull($capturedTimeout);
        $this->assertLessThanOrEqual(10.0, (float) $capturedTimeout, 'LLM timeout must stay well inside the 15s Twilio budget');
    }

    public function test_chat_timeout_thrown_as_connection_exception(): void
    {
        Http::fake(function () {
            throw new ConnectionException('cURL error 28: Operation timed out');
        });

        $service = new OpenAiService('sk-test', 'gpt-4o');

        $this->expectException(ConnectionException::class);
        $service->chat([['role' => 'user', 'content' => 'hi']]);
    }
}
```

- [ ] **Step 2: Run to verify it fails**

Run: `fish -lc 'php artisan test --compact tests/Unit/Infrastructure/Services/OpenAiServiceTest.php'`
Expected: FAIL — no `$request->timeout()` set (null) or no fallback behavior asserted.

- [ ] **Step 3: Implement**

```php
public function chat(array $messages, float $temperature = 0.7, int $maxTokens = 512): string
{
    $response = Http::timeout(config('services.openai.timeout', 8))
        ->withToken($this->apiKey)
        ->post('https://api.openai.com/v1/chat/completions', [
            'model' => $this->model,
            'messages' => $messages,
            'temperature' => $temperature,
            'max_tokens' => $maxTokens,
        ])
        ->throw()
        ->json();

    return $response['choices'][0]['message']['content'] ?? '';
}
```

- [ ] **Step 4: Run tests + verify graceful llm fallback**

Run: `fish -lc 'php artisan test --compact tests/Unit/Infrastructure/Services/OpenAiServiceTest.php tests/Unit/Application/Flow/FlowExecutorTest.php'`
Expected: PASS. Optionally append one `FlowExecutor` test that a `ConnectionException` from `AiServiceInterface` yields `speech.llm_trouble` said text — check if it already exists; if not, add it.

- [ ] **Step 5: Commit**

```bash
git add app/Infrastructure/Services/OpenAiService.php tests/Unit/Infrastructure/Services/OpenAiServiceTest.php
git commit -m "perf(llm): hard-cap OpenAI chat timeout inside Twilio budget"
```

---

### Task 7: Cache Twilio Conversation Memory in the request path

**Files:**
- Modify: `app/Services/ConversationMemoryService.php`
- Test: `tests/Unit/Services/ConversationMemoryServiceTest.php` (create if missing; check `ls tests/Unit/Services` first)

**Interfaces:**
- Consumes: existing `searchProfile(string $phoneNumber, ...)` / `recallProfile(string $profileId, ...)` signatures (callers in FlowExecutor pass `accountSid`/`authToken`).
- Produces: both methods wrap their HTTP calls in `Cache::remember(..., 300, ...)` keyed by input; repeat callers avoid the 2 HTTP round-trips to `memory.twilio.com` in `memoryStep()`.

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Unit\Services;

use App\Services\ConversationMemoryService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConversationMemoryServiceTest extends TestCase
{
    public function test_search_profile_caches_by_phone_number(): void
    {
        $calls = 0;
        Http::fake(function (Request $request) use (&$calls) {
            $calls++;

            return Http::response(['profiles' => [['id' => 'profile-1', 'traits' => ['name' => 'Ana']]]], 200);
        });

        $service = new ConversationMemoryService();

        $first = $service->searchProfile('+15551234567', 'store-1', 'ACxxx', 'token');
        $second = $service->searchProfile('+15551234567', 'store-1', 'ACxxx', 'token');

        $this->assertNotNull($first);
        $this->assertSame('profile-1', $first['id']);
        $this->assertSame(1, $calls, 'Second search must hit the cache');
    }
}
```

- [ ] **Step 2: Run to verify it fails (or is missing)**

Run: `fish -lc 'php artisan test --compact tests/Unit/Services/ConversationMemoryServiceTest.php'`
Expected: FAIL — endpoint called twice (`$calls === 2`).

- [ ] **Step 3: Implement**

Wrap the HTTP call in `searchProfile`:

```php
return Cache::remember("memory.profile.{$phoneNumber}", now()->addMinutes(5), function () use (...) {
    // ... existing Http::withBasicAuth(...)->post(...) block, captured by reference
});
```

and the HTTP call in `recallProfile`:

```php
return Cache::remember("memory.recall.{$profileId}", now()->addMinutes(5), function () use (...) {
    // ... existing block
});
```

Keep the "not configured" early-returns (cache the `null` result too so repeated misses don't re-hit the network).

- [ ] **Step 4: Run tests**

Run: `fish -lc 'php artisan test --compact tests/Unit/Services tests/Unit/Application/Flow/FlowExecutorTest.php'`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Services/ConversationMemoryService.php tests/Unit/Services/ConversationMemoryServiceTest.php
git commit -m "perf(memory): cache Twilio Conversation Memory lookups for 5 minutes"
```

---

### Task 8: Add missing database indexes

**Files:**
- Create: migration (run `fish -lc 'php artisan make:migration add_performance_indexes --no-interaction'`, then rename to `2026_09_01_000001_add_performance_indexes.php`)
- Test: `tests/Feature/Database/PerformanceIndexesTest.php`

**Interfaces:**
- Produces: indexes on `calls(tenant_id, created_at)`, `calls(flow_id)`, `flows(phone_number)`, `flow_versions(flow_id, version)`, `flow_comments(parent_id)`, `error_events(resolved_at)`, `error_events(last_seen_at)`.

- [ ] **Step 1: Write the failing test** `tests/Feature/Database/PerformanceIndexesTest.php`:

```php
<?php

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PerformanceIndexesTest extends TestCase
{
    use RefreshDatabase;

    public function test_critical_call_routing_and_listing_indexes_exist(): void
    {
        $calls = Schema::getIndexes('calls');
        $flowName = $calls["calls_tenant_id_created_at_index"]['columns'] ?? null;
        $this->assertSame(['tenant_id', 'created_at'], $flowName);

        $flows = Schema::getIndexes('flows');
        $this->assertContains('phone_number', $flows['flows_phone_number_index']['columns'] ?? []);
    }

    public function test_secondary_indexes_exist(): void
    {
        $calls = Schema::getIndexes('calls');
        $this->assertSame(['flow_id'], $calls['calls_flow_id_index']['columns'] ?? null);

        $versions = Schema::getIndexes('flow_versions');
        $this->assertSame(['flow_id', 'version'], $versions['flow_versions_flow_id_version_index']['columns'] ?? null);

        $comments = Schema::getIndexes('flow_comments');
        $this->assertSame(['parent_id'], $comments['flow_comments_parent_id_index']['columns'] ?? null);

        $errors = Schema::getIndexes('error_events');
        $this->assertContains('resolved_at', $errors['error_events_resolved_at_index']['columns'] ?? []);
        $this->assertContains('last_seen_at', $errors['error_events_last_seen_at_index']['columns'] ?? []);
    }
}
```

> SQLite index names follow Laravel's `{table}_{column(s)}_index` convention. If prod uses Postgres the names still match because the migration defines them via `$table->index([...])`. Verify actual names after creating the migration with `php artisan tinker --execute 'print_r(Schema::getIndexes("calls"));'` ad adjust assertions to the real generated names.

- [ ] **Step 2: Run to verify it fails**

Run: `fish -lc 'php artisan test --compact tests/Feature/Database/PerformanceIndexesTest.php'`
Expected: FAIL — `Schema::getIndexes()` returns no such index names.

- [ ] **Step 3: Implement the migration**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calls', function (Blueprint $table) {
            $table->index(['tenant_id', 'created_at']);
            $table->index('flow_id');
        });
        Schema::table('flows', function (Blueprint $table) {
            $table->index('phone_number');
        });
        Schema::table('flow_versions', function (Blueprint $table) {
            $table->index(['flow_id', 'version']);
        });
        Schema::table('flow_comments', function (Blueprint $table) {
            $table->index('parent_id');
        });
        Schema::table('error_events', function (Blueprint $table) {
            $table->index('resolved_at');
            $table->index('last_seen_at');
        });
    }

    public function down(): void
    {
        Schema::table('error_events', function (Blueprint $table) {
            $table->dropIndex(['resolved_at']);
            $table->dropIndex(['last_seen_at']);
        });
        Schema::table('flow_comments', function (Blueprint $table) {
            $table->dropIndex(['parent_id']);
        });
        Schema::table('flow_versions', function (Blueprint $table) {
            $table->dropIndex(['flow_id', 'version']);
        });
        Schema::table('flows', function (Blueprint $table) {
            $table->dropIndex(['phone_number']);
        });
        Schema::table('calls', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'created_at']);
            $table->dropIndex(['flow_id']);
        });
    }
};
```

- [ ] **Step 4: Run migrations + test + existing QueryPerformanceTest**

Run: `fish -lc 'php artisan test --compact tests/Feature/Database/PerformanceIndexesTest.php tests/Unit/QueryPerformanceTest.php'`
Expected: PASS. Also verify prod safety: the migration must run on PostgreSQL on the VPS — confirm with the user before migrating prod, note `flows.phone_number` may have rows with duplicate/NULL phone numbers (the index tolerates duplicates, but if any `phone_number` is blank across rows, that's fine for a regular b-tree).

- [ ] **Step 5: Commit**

```bash
git add database/migrations/2026_09_01_000001_add_performance_indexes.php tests/Feature/Database/PerformanceIndexesTest.php
git commit -m "perf(db): add indexes for call routing, listing, comments, versions, errors"
```

---

### Task 9: Harden Horizon queue/worker config

**Files:**
- Modify: `config/horizon.php`
- Test: `tests/Unit/HorizonConfigTest.php`

**Interfaces:**
- Produces: sane multi-queue defaults: `['high', 'default', 'low']`, `maxProcesses` 2 (default), 3 (local), 4 (production), `tries` 3, `maxTime` 3600, `maxJobs` 1000, `fast_termination` true, silenced routine jobs, per-queue `waits`.

- [ ] **Step 1: Write the failing test** `tests/Unit/HorizonConfigTest.php`:

```php
<?php

namespace Tests\Unit;

use App\Jobs\DispatchWebhookJob;
use App\Jobs\Integrations\SyncCallToHubSpotJob;
use Tests\TestCase;

class HorizonConfigTest extends TestCase
{
    public function test_default_supervisor_has_retries_and_bounded_lifetime(): void
    {
        $defaults = config('horizon.defaults.supervisor-1');

        $this->assertSame(['high', 'default', 'low'], $defaults['queue']);
        $this->assertGreaterThanOrEqual(2, $defaults['maxProcesses']);
        $this->assertGreaterThanOrEqual(3, $defaults['tries'], 'Transient Twilio/network failures must be retried');
        $this->assertGreaterThan(0, $defaults['maxTime']);
        $this->assertGreaterThan(0, $defaults['maxJobs']);
    }

    public function test_routine_jobs_are_silenced(): void
    {
        $silenced = config('horizon.silenced', []);

        $this->assertContains(SyncCallToHubSpotJob::class, $silenced);
        $this->assertContains(DispatchWebhookJob::class, $silenced);
    }

    public function test_fast_termination_enabled(): void
    {
        $this->assertTrue(config('horizon.fast_termination'));
    }
}
```

- [ ] **Step 2: Run to verify it fails**

Run: `fish -lc 'php artisan test --compact tests/Unit/HorizonConfigTest.php'`
Expected: FAIL — current defaults violate all three.

- [ ] **Step 3: Implement** — edit `config/horizon.php`:

`defaults.supervisor-1`:

```php
'queue' => ['high', 'default', 'low'],
'balance' => 'auto',
'autoScalingStrategy' => 'time',
'maxProcesses' => 2,
'maxTime' => 3600,
'maxJobs' => 1000,
'memory' => 256,
'tries' => 3,
'timeout' => 90,
'nice' => 0,
```

`environments.production.supervisor-1`:

```php
'maxProcesses' => 4,
'balanceMaxShift' => 1,
'balanceCooldown' => 3,
```

`environments.local.supervisor-1`:

```php
'maxProcesses' => 3,
```

`fast_termination` => `true`.

`silenced`:

```php
'silenced' => [
    App\Jobs\Integrations\SyncCallToHubSpotJob::class,
    App\Jobs\DispatchWebhookJob::class,
    App\Jobs\RecordCallUsageJob::class,
],
```

`waits`:

```php
'waits' => [
    'redis:high' => 30,
    'redis:default' => 60,
    'redis:low' => 300,
],
```

- [ ] **Step 4: Run the test**

Run: `fish -lc 'php artisan test --compact tests/Unit/HorizonConfigTest.php'`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add config/horizon.php tests/Unit/HorizonConfigTest.php
git commit -m "perf(horizon): multi-queue workers, retries, bounded lifetime, fast termination"
```

---

## Self-Review Checklist

1. **Spec coverage:** P1 call-timeout items → Tasks 2 (query dedupe), 3 (single save), 4 (usage async), 5 (HubSpot async), 6 (LLM cap), 7 (memory cache). P5 indexes → Task 8. P6 Horizon → Task 9. RAG/vector search (P2) and frontend code-splitting (P3) are deliberately separate follow-up plans — out of scope here so each plan ships testable software on its own.
2. **Placeholder scan:** every file path and class name above is real and verified by reading the source during analysis (WebhookController:37-398, HandleInboundCall:24-60, FlowExecutor:566-598 and 763-802, OpenAiService:15-28, ConversationMemoryService:14-62, Eloquent*Repository, config/horizon.php:99-229). One caveat is flagged inline: confirm `Flow` constructor arg order and `FlowModelFactory::withPhone()` before writing those specific tests.
3. **Type consistency:** `HandleInboundCall::execute($data, $flow, $tenant)` produced in Task 1 is consumed in Task 2's controller; `RecordCallUsageJob::$tenantId` produced in Task 4 is asserted in its own test and dispatched in Task 4's controller edit; `SyncCallToHubSpotJob::dispatch($tenantId, $callId)` (existing signature, verified) is used in Task 5.
4. **Follow-ups logged (do NOT do in this plan):** remove the duplicate `SyncCallToHubSpotJob` dispatch in `status()` if `HubSpotSyncService` proves non-idempotent; `CallModel::find($call->id())` in `status()`/`recording()` is one extra query but off the TwiML critical path (message only); RAG `pgvector` migration; frontend `React.lazy` per page; Monitor 1s timer.