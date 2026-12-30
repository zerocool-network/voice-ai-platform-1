<?php

namespace App\Services;

use App\Domain\Flow\Repositories\FlowRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Call\CallModel;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use Illuminate\Http\Request;

/**
 * Finds the tenant whose resources a Twilio request acts on.
 */
class TwilioRequestOwner
{
    public function __construct(private readonly FlowRepositoryInterface $flowRepository) {}

    /** Owner of the flow a new call will run. */
    public function forFlow(Request $request): ?TenantModel
    {
        $flowId = $request->input('flow_id');
        $number = $request->input('To');

        // Same precedence as HandleInboundCall, so the owner is always the one whose flow runs.
        $flow = match (true) {
            $flowId !== null => is_string($flowId) && $flowId !== '' ? $this->flowRepository->findById($flowId) : null,
            is_string($number) && $number !== '' => $this->flowRepository->findByPhoneNumber($number),
            default => null,
        };

        return $flow === null ? null : TenantModel::find($flow->tenantId());
    }

    /** Owner of a call that already exists. */
    public function forCall(Request $request): ?TenantModel
    {
        $callSid = $request->input('CallSid');

        if (! is_string($callSid) || $callSid === '') {
            return null;
        }

        return TenantModel::find(CallModel::where('call_sid', $callSid)->value('tenant_id'));
    }
}
