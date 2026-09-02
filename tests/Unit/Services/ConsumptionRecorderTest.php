<?php

namespace Tests\Unit\Services;

use App\Infrastructure\Persistence\Eloquent\ConsumptionRecordModel;
use App\Services\ConsumptionRecorder;
use Database\Factories\CallModelFactory;
use Database\Factories\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsumptionRecorderTest extends TestCase
{
    use RefreshDatabase;

    public function test_records_minutes_aggregate(): void
    {
        $tenant = TenantFactory::new()->create();

        $recorder = new ConsumptionRecorder;

        $record = $recorder->record($tenant->id, 'minutes', 2, costCents: 20);

        $this->assertDatabaseHas('consumption_records', [
            'tenant_id' => $tenant->id,
            'type' => 'minutes',
            'amount' => 2,
            'cost_cents' => 20,
        ]);
        $this->assertNotNull($record);
        $this->assertInstanceOf(ConsumptionRecordModel::class, $record);
    }

    public function test_records_llm_tokens_with_traceability(): void
    {
        $tenant = TenantFactory::new()->create();
        $call = CallModelFactory::new()->create(['tenant_id' => $tenant->id]);

        $recorder = new ConsumptionRecorder;
        $record = $recorder->record($tenant->id, 'llm_input_tokens', 120);

        $this->assertDatabaseHas('consumption_records', [
            'tenant_id' => $tenant->id,
            'type' => 'llm_input_tokens',
            'amount' => 120,
            'cost_cents' => 0,
        ]);

        $record = $recorder->record(
            $tenant->id,
            'llm_output_tokens',
            350,
            costCents: 7,
            callId: $call->id,
        );

        $this->assertDatabaseHas('consumption_records', [
            'tenant_id' => $tenant->id,
            'type' => 'llm_output_tokens',
            'amount' => 350,
            'cost_cents' => 7,
            'call_id' => $call->id,
        ]);
    }

    public function test_scope_records_to_tenant(): void
    {
        $tenantA = TenantFactory::new()->create();
        $tenantB = TenantFactory::new()->create();

        $recorder = new ConsumptionRecorder;
        $recorder->record($tenantA->id, 'minutes', 5, costCents: 50);
        $recorder->record($tenantB->id, 'minutes', 9, costCents: 90);

        $this->assertDatabaseHas('consumption_records', [
            'tenant_id' => $tenantA->id,
            'type' => 'minutes',
            'amount' => 5,
        ]);
        $this->assertDatabaseHas('consumption_records', [
            'tenant_id' => $tenantB->id,
            'type' => 'minutes',
            'amount' => 9,
        ]);
    }
}
