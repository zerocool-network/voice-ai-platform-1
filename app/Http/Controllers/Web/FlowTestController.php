<?php

namespace App\Http\Controllers\Web;

use App\Application\Flow\Services\FlowGraphErrorMessages;
use App\Domain\Flow\Services\FlowGraphValidator;
use App\Domain\Flow\ValueObjects\FlowConfig;
use App\Http\Controllers\Controller;
use App\Http\Requests\FlowSimulateRequest;
use App\Infrastructure\Persistence\Eloquent\Flow\FlowModel;
use App\Services\FlowSimulator;
use Illuminate\Http\JsonResponse;

class FlowTestController extends Controller
{
    public function __construct(
        private readonly FlowSimulator $simulator,
        private readonly FlowGraphValidator $flowGraphValidator,
        private readonly FlowGraphErrorMessages $flowGraphErrorMessages,
    ) {}

    public function simulate(FlowSimulateRequest $request, string $flow): JsonResponse
    {
        $flowModel = FlowModel::where('id', $flow)
            ->where('tenant_id', $request->user()->tenant_id)
            ->firstOrFail();

        $config = FlowConfig::fromArray($flowModel->config);
        $graphErrors = $this->flowGraphErrorMessages->translate(
            $this->flowGraphValidator->validate($config),
        );
        $results = $this->simulator->simulate($config, $request->scenario());

        return response()->json([
            'flow_name' => $flowModel->name,
            'steps_count' => count($config->steps()),
            'results' => $results,
            'errors' => $graphErrors,
        ]);
    }
}
