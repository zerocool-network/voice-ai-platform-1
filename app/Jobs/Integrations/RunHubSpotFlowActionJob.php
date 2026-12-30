<?php

namespace App\Jobs\Integrations;

use App\Enums\HubSpotFlowAction;
use App\Enums\IntegrationProvider;
use App\Infrastructure\Persistence\Eloquent\Call\CallModel;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use App\Services\Integrations\HubSpot\HubSpotFlowActionService;
use App\Services\Integrations\IntegrationConnectionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class RunHubSpotFlowActionJob implements ShouldQueue
{
    use Queueable;

    /** @param array<array-key, mixed> $properties */
    public function __construct(
        public string $tenantId,
        public string $callId,
        public string $stepId,
        public HubSpotFlowAction $action,
        public array $properties = [],
    ) {}

    public function handle(HubSpotFlowActionService $actions, IntegrationConnectionService $connections): void
    {
        $tenant = TenantModel::find($this->tenantId);
        $call = CallModel::where('tenant_id', $this->tenantId)->find($this->callId);

        // A flow can pass through the same step again; one call must not open the same ticket twice.
        $onceKey = "hubspot-flow-action:{$this->callId}:{$this->stepId}";

        if ($tenant === null || $call === null || ! Cache::add($onceKey, true, now()->addDay())) {
            return;
        }

        try {
            $actions->run($tenant, $call, $this->action, $this->properties);
            $connections->put($tenant, IntegrationProvider::HubSpot, [
                'last_sync_at' => now()->toIso8601String(),
                'last_error' => null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('HubSpot flow action failed', [
                'tenant_id' => $tenant->id,
                'call_id' => $call->id,
                'step_id' => $this->stepId,
                'action' => $this->action->value,
                'message' => $e->getMessage(),
            ]);
            $connections->put($tenant, IntegrationProvider::HubSpot, ['last_error' => $e->getMessage()]);
            activity()
                ->event('hubspot_sync_failed')
                ->performedOn($tenant)
                ->withProperties(['call_id' => $call->id, 'action' => $this->action->value])
                ->log('HubSpot flow action failed');
        }
    }
}
