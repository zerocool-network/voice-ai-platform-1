<?php

namespace App\Http\Controllers\Web;

use App\Domain\Billing\PlanDefinitions;
use App\Http\Controllers\Controller;
use App\Infrastructure\Persistence\Eloquent\ConsumptionRecordModel;
use App\Infrastructure\Persistence\Eloquent\Flow\FlowModel;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BillingController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewBilling');
        /** @var TenantModel $tenant */
        $tenant = TenantModel::findOrFail($request->user()->tenant_id);

        $currentPlan = PlanDefinitions::find($tenant->plan) ?? PlanDefinitions::find('free');
        $allPlans = PlanDefinitions::all();

        return Inertia::render('Billing/Index', [
            'tenant' => $tenant,
            'currentPlan' => $currentPlan,
            'plans' => $allPlans,
            'checkout' => $request->query('checkout'),
            'consumption' => $this->consumptionSummary($tenant->id),
        ]);
    }

    /** @return array<string, mixed> */
    private function consumptionSummary(string $tenantId): array
    {
        $since = now()->subDays(30);

        $byType = ConsumptionRecordModel::query()
            ->where('tenant_id', $tenantId)
            ->where('created_at', '>=', $since)
            ->select('type', DB::raw('SUM(amount) as total'))
            ->groupBy('type')
            ->pluck('total', 'type')
            ->map(fn ($v) => (int) $v)
            ->all();

        $byDay = ConsumptionRecordModel::query()
            ->where('tenant_id', $tenantId)
            ->where('created_at', '>=', $since)
            ->select(DB::raw('DATE(created_at) as date'), 'type', DB::raw('SUM(amount) as total'))
            ->groupBy('date', 'type')
            ->orderBy('date')
            ->toBase()
            ->get()
            ->map(fn ($row) => ['date' => $row->date, 'type' => $row->type, 'total' => (int) $row->total])
            ->groupBy('date')
            ->toArray();

        $byFlow = ConsumptionRecordModel::query()
            ->where('tenant_id', $tenantId)
            ->where('created_at', '>=', $since)
            ->whereNotNull('flow_id')
            ->select('flow_id', 'type', DB::raw('SUM(amount) as total'))
            ->groupBy('flow_id', 'type')
            ->toBase()
            ->get()
            ->map(fn ($row) => [
                'flow_id' => $row->flow_id,
                'type' => $row->type,
                'total' => (int) $row->total,
            ])
            ->values();

        $flowNames = FlowModel::query()
            ->whereIn('id', $byFlow->pluck('flow_id')->unique()->all())
            ->pluck('name', 'id')
            ->all();

        $byFlow = $byFlow->map(function (array $row) use ($flowNames) {
            $row['flow_name'] = $flowNames[$row['flow_id']] ?? __('ui.comment_unknown');

            return $row;
        })->values()->toArray();

        return [
            'by_type' => $byType,
            'by_day' => $byDay,
            'by_flow' => $byFlow,
        ];
    }

    public function updatePlan(Request $request): RedirectResponse
    {
        Gate::authorize('manageBilling');
        $validated = $request->validate([
            'plan' => ['required', 'string', 'in:free,pro,enterprise'],
        ]);

        /** @var TenantModel $tenant */
        $tenant = TenantModel::findOrFail($request->user()->tenant_id);
        $previousPlan = $tenant->plan;
        $tenant->update(['plan' => $validated['plan']]);

        activity('billing')
            ->causedBy($request->user())
            ->event('plan_changed')
            ->withProperties(['from' => $previousPlan, 'to' => $validated['plan']])
            ->log(":causer.name cambió el plan de {$previousPlan} a {$validated['plan']}");

        return redirect()->route('billing.index')
            ->with('success', __('ui.flash_plan_updated', ['plan' => ucfirst($validated['plan'])]));
    }
}
