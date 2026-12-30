<?php

namespace App\Jobs\Integrations;

use App\Infrastructure\Persistence\Eloquent\Call\CallModel;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use App\Services\Integrations\HubSpot\HubSpotSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncCallToHubSpotJob implements ShouldQueue
{
    use Queueable;

    /** @param bool $contactOnly Mid-call sync: the note and ticket wait for the sync at the end of the call. */
    public function __construct(
        public string $tenantId,
        public string $callId,
        public bool $contactOnly = false,
    ) {}

    public function handle(HubSpotSyncService $sync): void
    {
        $tenant = TenantModel::find($this->tenantId);
        $call = CallModel::find($this->callId);

        if ($tenant === null || $call === null) {
            return;
        }

        if ($call->tenant_id !== $this->tenantId) {
            return;
        }

        $sync->syncCall($tenant, $call, $this->contactOnly);
    }
}
