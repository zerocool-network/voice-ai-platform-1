<?php

namespace App\Infrastructure\Persistence\Eloquent;

use App\Infrastructure\Persistence\Eloquent\Call\CallModel;
use App\Infrastructure\Persistence\Eloquent\Flow\FlowModel;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use Carbon\Carbon;
use Database\Factories\ConsumptionRecordModelFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $tenant_id
 * @property string|null $call_id
 * @property string|null $flow_id
 * @property string $type
 * @property int $amount
 * @property int $cost_cents
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ConsumptionRecordModel extends Model
{
    /** @use HasFactory<ConsumptionRecordModelFactory> */
    use HasFactory, HasUuids;

    protected $table = 'consumption_records';

    protected $fillable = [
        'id',
        'tenant_id',
        'call_id',
        'flow_id',
        'type',
        'amount',
        'cost_cents',
    ];

    /** @return BelongsTo<TenantModel, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(TenantModel::class, 'tenant_id');
    }

    /** @return BelongsTo<CallModel, $this> */
    public function call(): BelongsTo
    {
        return $this->belongsTo(CallModel::class, 'call_id');
    }

    /** @return BelongsTo<FlowModel, $this> */
    public function flow(): BelongsTo
    {
        return $this->belongsTo(FlowModel::class, 'flow_id');
    }

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'cost_cents' => 'integer',
        ];
    }
}
