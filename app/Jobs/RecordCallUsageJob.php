<?php

namespace App\Jobs;

use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use App\Services\UsageTrackingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Reports the call to Stripe outside the webhook, so billing never delays the caller. */
class RecordCallUsageJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $tenantId) {}

    public function handle(UsageTrackingService $usage): void
    {
        $tenant = TenantModel::find($this->tenantId);

        if ($tenant !== null) {
            $usage->incrementCallCount($tenant);
        }
    }
}
