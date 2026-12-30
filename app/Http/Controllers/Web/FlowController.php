<?php

namespace App\Http\Controllers\Web;

use App\Application\Flow\Services\FlowGraphErrorMessages;
use App\Application\Flow\Services\FlowSpeechLocale;
use App\Application\Flow\Services\TwilioPublicUrl;
use App\Domain\Flow\Entities\Flow;
use App\Domain\Flow\Repositories\FlowRepositoryInterface;
use App\Domain\Flow\Services\FlowGraphValidator;
use App\Domain\Flow\Services\FlowTemplates;
use App\Domain\Flow\ValueObjects\FlowConfig;
use App\Http\Controllers\Controller;
use App\Http\Requests\FlowRequest;
use App\Infrastructure\Persistence\Eloquent\ElevenLabs\ElevenLabsAgentModel;
use App\Infrastructure\Persistence\Eloquent\Flow\FlowModel;
use App\Infrastructure\Persistence\Eloquent\Flow\FlowVersionModel;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use Twilio\Rest\Client;
use Twilio\TwiML\VoiceResponse;

class FlowController extends Controller
{
    public function __construct(
        private readonly FlowRepositoryInterface $flowRepository,
        private readonly FlowGraphValidator $flowGraphValidator,
        private readonly FlowGraphErrorMessages $flowGraphErrorMessages,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('manageFlows');
        $flows = FlowModel::query()
            ->where('tenant_id', $request->user()->tenant_id)
            ->select(['id', 'name', 'description', 'phone_number', 'is_active', 'version', 'tenant_id', 'created_at'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return Inertia::render('Flows/Index', [
            'flows' => $flows,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Flows/Create', [
            'templates' => FlowTemplates::all(),
            'languages' => config('flow.languages'),
            'defaultLanguage' => FlowSpeechLocale::fromAppLocale(app()->getLocale()),
        ]);
    }

    public function store(FlowRequest $request): RedirectResponse
    {
        $tenant = TenantModel::findOrFail($request->user()->tenant_id);

        $activeFlows = FlowModel::where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->count();

        $limits = ['free' => 3, 'pro' => 10, 'enterprise' => 999];
        $limit = $limits[$tenant->plan] ?? 3;

        if ($activeFlows >= $limit) {
            return redirect()->route('flows.index')
                ->with('error', __('ui.flash_plan_limit', ['current' => $activeFlows, 'limit' => $limit]));
        }

        $templateId = $request->input('template_id');
        $configArray = null;

        if ($templateId !== null) {
            foreach (FlowTemplates::all() as $tmpl) {
                if ($tmpl['id'] === $templateId) {
                    $configArray = $tmpl['config'];
                    break;
                }
            }
        }

        if ($configArray === null) {
            $configArray = [
                'start_step' => 's1',
                'steps' => [
                    's1' => ['id' => 's1', 'type' => 'say', 'config' => ['text' => 'Hello from ZeroVoice'], 'next' => 'hangup'],
                    'hangup' => ['id' => 'hangup', 'type' => 'hangup'],
                ],
            ];
        }

        $flow = new Flow(
            id: (string) Str::uuid(),
            tenantId: $request->user()->tenant_id,
            name: $request->name,
            description: $request->description,
            phoneNumber: $request->phone_number,
            config: FlowConfig::fromArray($configArray),
            isActive: $request->boolean('is_active'),
            language: FlowSpeechLocale::bcp47($request->language),
        );

        $this->flowRepository->save($flow);

        return redirect()->route('flows.index')
            ->with('success', __('ui.flash_flow_created', ['name' => $flow->name()]));
    }

    public function edit(Request $request, string $id): Response
    {
        $flow = $this->flowRepository->findById($id);

        if ($flow === null || $flow->tenantId() !== $request->user()->tenant_id) {
            abort(404);
        }

        return Inertia::render('Flows/Edit', [
            'flow' => $this->toArray($flow),
            'languages' => config('flow.languages'),
        ]);
    }

    public function update(FlowRequest $request, string $id): RedirectResponse
    {
        $flow = $this->flowRepository->findById($id);

        if ($flow === null || $flow->tenantId() !== $request->user()->tenant_id) {
            abort(404);
        }

        $configData = $request->filled('config')
            ? (is_string($request->config) ? json_decode($request->config, true) : $request->config)
            : $flow->getConfig();

        $oldConfig = $flow->getConfig();
        $configChanged = $request->filled('config') && $oldConfig !== $configData;

        if ($configChanged) {
            FlowVersionModel::create([
                'flow_id' => $flow->id(),
                'user_id' => $request->user()->id,
                'version' => $flow->version(),
                'config' => $oldConfig,
                'change_description' => $request->change_description,
            ]);
        }

        $updated = new Flow(
            id: $flow->id(),
            tenantId: $flow->tenantId(),
            name: $request->name,
            description: $request->description,
            phoneNumber: $request->phone_number,
            config: FlowConfig::fromArray($configData),
            isActive: $request->boolean('is_active'),
            version: $flow->version() + ($configChanged ? 1 : 0),
            language: FlowSpeechLocale::bcp47($request->language ?? $flow->language()),
        );

        $this->flowRepository->save($updated);

        if ($request->header('X-Inertia')) {
            return redirect()->back()
                ->with('success', __('ui.flash_flow_updated', ['name' => $updated->name()]));
        }

        return redirect()->route('flows.index')
            ->with('success', __('ui.flash_flow_updated', ['name' => $updated->name()]));
    }

    public function versions(Request $request, string $id): JsonResponse
    {
        $flow = $this->flowRepository->findById($id);

        if ($flow === null || $flow->tenantId() !== $request->user()->tenant_id) {
            abort(404);
        }

        $versions = FlowVersionModel::query()
            ->where('flow_id', $flow->id())
            ->with('user:id,name,email')
            ->orderBy('version', 'desc')
            ->get();

        return response()->json($versions);
    }

    public function restore(Request $request, string $id, string $versionId): RedirectResponse
    {
        $flow = $this->flowRepository->findById($id);

        if ($flow === null || $flow->tenantId() !== $request->user()->tenant_id) {
            abort(404);
        }

        $version = FlowVersionModel::query()
            ->where('id', $versionId)
            ->where('flow_id', $id)
            ->firstOrFail();

        FlowVersionModel::create([
            'flow_id' => $flow->id(),
            'user_id' => $request->user()->id,
            'version' => $flow->version(),
            'config' => $flow->getConfig(),
            'change_description' => __('ui.version_snapshot_before_restore', ['version' => $version->version]),
        ]);

        $restored = new Flow(
            id: $flow->id(),
            tenantId: $flow->tenantId(),
            name: $flow->name(),
            description: $flow->description(),
            phoneNumber: $flow->phoneNumber(),
            config: FlowConfig::fromArray($version->config),
            isActive: $flow->isActive(),
            version: $flow->version() + 1,
            language: $flow->language(),
        );

        $this->flowRepository->save($restored);

        return redirect()->route('flows.show', $flow->id())
            ->with('success', __('ui.flash_flow_restored', ['version' => $version->version]));
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        $flow = $this->flowRepository->findById($id);

        if ($flow === null || $flow->tenantId() !== $request->user()->tenant_id) {
            abort(404);
        }

        $this->flowRepository->delete($id);

        return redirect()->route('flows.index')
            ->with('success', __('ui.flash_flow_deleted'));
    }

    public function show(Request $request, string $id): Response
    {
        $flow = $this->flowRepository->findById($id);

        if ($flow === null || $flow->tenantId() !== $request->user()->tenant_id) {
            abort(404);
        }

        $agents = ElevenLabsAgentModel::query()
            ->where('tenant_id', $request->user()->tenant_id)
            ->orderBy('name')
            ->get(['elevenlabs_agent_id', 'name'])
            ->map(fn (ElevenLabsAgentModel $agent): array => [
                'id' => $agent->elevenlabs_agent_id,
                'name' => $agent->name,
            ])
            ->values()
            ->all();

        return Inertia::render('Flows/Builder', [
            'flow' => $this->toArray($flow),
            'languages' => config('flow.languages'),
            'speechVoices' => config('flow.voices'),
            'agents' => $agents,
        ]);
    }

    public function duplicate(Request $request, string $id): RedirectResponse
    {
        $flow = $this->flowRepository->findById($id);

        if ($flow === null || $flow->tenantId() !== $request->user()->tenant_id) {
            abort(404);
        }

        $duplicate = new Flow(
            id: (string) Str::uuid(),
            tenantId: $flow->tenantId(),
            name: $flow->name().' (Copy)',
            description: $flow->description(),
            phoneNumber: $flow->phoneNumber(),
            config: $flow->config(),
            language: $flow->language(),
        );

        $this->flowRepository->save($duplicate);

        return redirect()->route('flows.index')
            ->with('success', __('ui.flash_flow_created', ['name' => $duplicate->name()]));
    }

    public function export(Request $request, string $id): JsonResponse
    {
        $flow = $this->flowRepository->findById($id);

        if ($flow === null || $flow->tenantId() !== $request->user()->tenant_id) {
            abort(404);
        }

        return response()->json([
            'name' => $flow->name(),
            'description' => $flow->description(),
            'phone_number' => $flow->phoneNumber(),
            'language' => $flow->language(),
            'config' => $flow->getConfig(),
            'export_version' => 1,
            'exported_at' => now()->toIso8601String(),
        ])->withHeaders([
            'Content-Disposition' => 'attachment; filename="'.str_replace(' ', '_', $flow->name()).'.json"',
            'Content-Type' => 'application/json',
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:json', 'max:2048'],
        ]);

        $content = json_decode($request->file('file')->get(), true, 512, JSON_THROW_ON_ERROR);

        if (! isset($content['name'], $content['config'])) {
            return redirect()->route('flows.index')
                ->with('error', __('ui.flash_invalid_format'));
        }

        try {
            $importedConfig = FlowConfig::fromArray($content['config']);
        } catch (InvalidArgumentException $exception) {
            return redirect()->route('flows.index')
                ->with('error', $this->flowGraphErrorMessages->fromConfigException($exception));
        }

        $graphErrors = $this->flowGraphErrorMessages->translate($this->flowGraphValidator->validate($importedConfig));
        if ($graphErrors !== []) {
            return redirect()->route('flows.index')
                ->with('error', $graphErrors[0]['message']);
        }

        $flow = new Flow(
            id: (string) Str::uuid(),
            tenantId: $request->user()->tenant_id,
            name: $content['name'],
            description: $content['description'] ?? '',
            phoneNumber: $content['phone_number'] ?? null,
            config: $importedConfig,
            isActive: false,
            language: FlowSpeechLocale::bcp47($content['language'] ?? null),
        );

        $this->flowRepository->save($flow);

        return redirect()->route('flows.show', $flow->id())
            ->with('success', __('ui.flash_flow_imported', ['name' => $flow->name()]));
    }

    public function test(Request $request, string $id): JsonResponse
    {
        $flow = $this->flowRepository->findById($id);

        if ($flow === null || $flow->tenantId() !== $request->user()->tenant_id) {
            abort(404);
        }

        $graphErrors = $this->flowGraphErrorMessages->translate($this->flowGraphValidator->validate($flow->config()));
        if ($graphErrors !== []) {
            return response()->json([
                'error' => $graphErrors[0]['message'],
                'errors' => $graphErrors,
            ], 422);
        }

        $request->validate([
            'phone_number' => ['required', 'string', 'max:20'],
        ]);

        $fromNumber = $flow->phoneNumber();

        if ($fromNumber === null || $fromNumber === '') {
            $tenant = TenantModel::find($flow->tenantId());
            $fromNumber = $tenant?->settings['twilio_phone_number'] ?? null;
        }

        if (empty($fromNumber)) {
            return response()->json([
                'error' => __('ui.flash_no_phone_configured'),
            ], 422);
        }

        try {
            $twilio = app(Client::class);

            $voiceResponse = new VoiceResponse;
            $voiceResponse->redirect(
                TwilioPublicUrl::to('/twilio/inbound').'?flow_id='.$flow->id(),
            );

            $twilio->calls->create(
                $request->phone_number,
                $fromNumber,
                [
                    'twiml' => (string) $voiceResponse,
                    'statusCallback' => TwilioPublicUrl::to('/twilio/status'),
                ]
            );

            return response()->json(['status' => 'call_initiated']);
        } catch (\Throwable $e) {
            return response()->json(['error' => __('ui.flash_call_failed', ['error' => $e->getMessage()])], 500);
        }
    }

    /** @return array<string, mixed> */
    private function toArray(Flow $flow): array
    {
        return [
            'id' => $flow->id(),
            'name' => $flow->name(),
            'description' => $flow->description(),
            'phone_number' => $flow->phoneNumber(),
            'language' => FlowSpeechLocale::bcp47($flow->language()),
            'config' => $flow->getConfig(),
            'is_active' => $flow->isActive(),
            'version' => $flow->version(),
        ];
    }
}
