<?php

namespace App\Services;

use App\Infrastructure\Persistence\Eloquent\ConsumptionRecordModel;

class ConsumptionRecorder
{
    public function record(
        string $tenantId,
        string $type,
        int $amount,
        int $costCents = 0,
        ?string $callId = null,
        ?string $flowId = null,
    ): ConsumptionRecordModel {
        return ConsumptionRecordModel::create([
            'tenant_id' => $tenantId,
            'type' => $type,
            'amount' => $amount,
            'cost_cents' => $costCents,
            'call_id' => $callId,
            'flow_id' => $flowId,
        ]);
    }
}
