<?php

namespace App\Http\Controllers\Web;

use App\Domain\Tenant\Repositories\TenantRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Infrastructure\Persistence\Eloquent\ElevenLabs\ElevenLabsAgentModel;
use App\Infrastructure\Services\ElevenLabs\ElevenLabsAgentApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ElevenLabsAgentController extends Controller
{
    private const GUARDRAIL_CATEGORIES = ['harassment', 'profanity', 'sexual', 'violence', 'self_harm', 'medical_and_legal'];

    public function __construct(
        private readonly TenantRepositoryInterface $tenantRepository,
    ) {}

    /** @return array<string, mixed> */
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'system_prompt' => ['nullable', 'string', 'max:10000'],
            'first_message' => ['nullable', 'string', 'max:500'],
            'language' => ['nullable', 'string', 'max:10'],
            'llm_model' => ['nullable', 'string', 'max:255'],
            'llm_temperature' => ['nullable', 'numeric', 'min:0', 'max:2'],
            'llm_max_tokens' => ['nullable', 'integer', 'min:100', 'max:4096'],
            'tts_voice_id' => ['nullable', 'string', 'max:255'],
            'tts_model' => ['nullable', 'string', 'max:255'],
            'turn_sensitivity' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'stt_provider' => ['nullable', 'string', 'max:255'],

            'tools' => ['nullable', 'array'],
            'tools.*.name' => ['required', 'string', 'max:255'],
            'tools.*.description' => ['nullable', 'string', 'max:1000'],
            'tools.*.method' => ['nullable', 'string', 'in:GET,POST,PUT,PATCH,DELETE'],
            'tools.*.url' => ['required', 'string', 'max:2000'],
            'tools.*.params' => ['nullable', 'array'],
            'tools.*.params.*.name' => ['required', 'string', 'max:255'],
            'tools.*.params.*.type' => ['nullable', 'string', 'in:string,number,integer,boolean'],
            'tools.*.params.*.description' => ['nullable', 'string', 'max:500'],
            'tools.*.params.*.required' => ['nullable', 'boolean'],

            'built_in_tools' => ['nullable', 'array'],
            'built_in_tools.end_call' => ['nullable', 'boolean'],
            'built_in_tools.language_detection' => ['nullable', 'boolean'],
            'built_in_tools.voicemail_detection' => ['nullable', 'boolean'],
            'built_in_tools.transfer_to_number' => ['nullable', 'boolean'],
            'built_in_tools.transfer_number' => ['nullable', 'string', 'max:32'],

            'guardrails' => ['nullable', 'array'],
            'guardrails.focus' => ['nullable', 'boolean'],
            'guardrails.prompt_injection' => ['nullable', 'boolean'],
            'guardrails.content' => ['nullable', 'array'],
            ...collect(self::GUARDRAIL_CATEGORIES)->mapWithKeys(fn (string $category) => [
                "guardrails.content.{$category}.enabled" => ['nullable', 'boolean'],
                "guardrails.content.{$category}.threshold" => ['nullable', 'numeric', 'min:0', 'max:1'],
            ])->all(),

            'knowledge_base' => ['nullable', 'array'],
            'knowledge_base.*.id' => ['required', 'string'],
            'knowledge_base.*.name' => ['nullable', 'string', 'max:255'],
            'knowledge_base.*.type' => ['nullable', 'string', 'in:file,url,text'],
            'rag_enabled' => ['nullable', 'boolean'],
        ];
    }

    /** Resolves the tenant's ElevenLabs API service, or a 422 JSON response if no key is configured. */
    private function requireApiService(Request $request): ElevenLabsAgentApiService|JsonResponse
    {
        $tenant = $this->tenantRepository->findById($request->user()->tenant_id);
        abort_if($tenant === null, 404);

        $apiKey = $tenant->settings()['elevenlabs_api_key'] ?? null;
        if (! $apiKey) {
            return response()->json(['message' => 'Configure your ElevenLabs API key in Tenant Settings first.'], 422);
        }

        return new ElevenLabsAgentApiService($apiKey);
    }

    public function index(Request $request): Response
    {
        Gate::authorize('manageAgents');
        $localAgents = ElevenLabsAgentModel::where('tenant_id', $request->user()->tenant_id)
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('Settings/Agents/Index', [
            'agents' => $localAgents,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manageAgents');
        $validated = $request->validate($this->rules());

        $tenant = $this->tenantRepository->findById($request->user()->tenant_id);
        abort_if($tenant === null, 404);

        $apiKey = $tenant->settings()['elevenlabs_api_key'] ?? null;
        if (! $apiKey) {
            return redirect()->route('settings.agents.index')
                ->with('success', 'Configure your ElevenLabs API key in Tenant Settings first.');
        }

        $api = new ElevenLabsAgentApiService($apiKey);

        try {
            $result = $api->create($validated);
        } catch (\RuntimeException $e) {
            return redirect()->route('settings.agents.index')
                ->with('error', 'Failed to create agent: '.$e->getMessage());
        }

        ElevenLabsAgentModel::create([
            'tenant_id' => $request->user()->tenant_id,
            'name' => $validated['name'],
            'elevenlabs_agent_id' => $result['agent_id'],
            'config' => $validated,
        ]);

        return redirect()->route('settings.agents.index')
            ->with('success', 'Agent created.');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        Gate::authorize('manageAgents');
        $agent = ElevenLabsAgentModel::where('tenant_id', $request->user()->tenant_id)
            ->where('id', $id)
            ->firstOrFail();

        $validated = $request->validate($this->rules());

        $tenant = $this->tenantRepository->findById($request->user()->tenant_id);
        abort_if($tenant === null, 404);

        $apiKey = $tenant->settings()['elevenlabs_api_key'] ?? null;
        if (! $apiKey) {
            return redirect()->route('settings.agents.index')
                ->with('success', 'Configure your ElevenLabs API key in Tenant Settings.');
        }

        $api = new ElevenLabsAgentApiService($apiKey);

        try {
            $api->update($agent->elevenlabs_agent_id, $validated);
        } catch (\RuntimeException $e) {
            return redirect()->route('settings.agents.index')
                ->with('error', 'Failed to update agent: '.$e->getMessage());
        }

        $agent->update([
            'name' => $validated['name'],
            'config' => $validated,
        ]);

        return redirect()->route('settings.agents.index')
            ->with('success', 'Agent updated.');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        Gate::authorize('manageAgents');
        $agent = ElevenLabsAgentModel::where('tenant_id', $request->user()->tenant_id)
            ->where('id', $id)
            ->firstOrFail();

        $tenant = $this->tenantRepository->findById($request->user()->tenant_id);
        abort_if($tenant === null, 404);

        $apiKey = $tenant->settings()['elevenlabs_api_key'] ?? null;
        if ($apiKey) {
            $api = new ElevenLabsAgentApiService($apiKey);

            try {
                $api->delete($agent->elevenlabs_agent_id);
            } catch (\RuntimeException) {
                // Agent may already be deleted in ElevenLabs — remove locally regardless
            }
        }

        $agent->delete();

        return redirect()->route('settings.agents.index')
            ->with('success', 'Agent removed.');
    }

    public function syncFromApi(Request $request): RedirectResponse
    {
        Gate::authorize('manageAgents');
        $tenant = $this->tenantRepository->findById($request->user()->tenant_id);
        abort_if($tenant === null, 404);

        $apiKey = $tenant->settings()['elevenlabs_api_key'] ?? null;
        if (! $apiKey) {
            return redirect()->route('settings.agents.index')
                ->with('success', 'Configure your ElevenLabs API key in Tenant Settings first.');
        }

        $api = new ElevenLabsAgentApiService($apiKey);

        try {
            $remoteAgents = $api->list();
        } catch (\RuntimeException $e) {
            return redirect()->route('settings.agents.index')
                ->with('error', 'Failed to sync agents: '.$e->getMessage());
        }

        $existingIds = ElevenLabsAgentModel::where('tenant_id', $request->user()->tenant_id)
            ->pluck('elevenlabs_agent_id');

        foreach ($remoteAgents as $remote) {
            if (! $existingIds->contains($remote['agent_id'])) {
                ElevenLabsAgentModel::create([
                    'tenant_id' => $request->user()->tenant_id,
                    'name' => $remote['name'] ?? 'Unnamed Agent',
                    'elevenlabs_agent_id' => $remote['agent_id'],
                    'config' => [
                        'name' => $remote['name'] ?? 'Unnamed Agent',
                    ],
                ]);
            }
        }

        return redirect()->route('settings.agents.index')
            ->with('success', 'Agents synced from ElevenLabs.');
    }

    public function signedUrl(Request $request, string $id): JsonResponse
    {
        Gate::authorize('manageAgents');
        $agent = ElevenLabsAgentModel::where('tenant_id', $request->user()->tenant_id)
            ->where('id', $id)
            ->firstOrFail();

        $tenant = $this->tenantRepository->findById($request->user()->tenant_id);
        abort_if($tenant === null, 404);

        $apiKey = $tenant->settings()['elevenlabs_api_key'] ?? null;
        if (! $apiKey) {
            return response()->json(['message' => 'Configure your ElevenLabs API key in Tenant Settings first.'], 422);
        }

        $api = new ElevenLabsAgentApiService($apiKey);

        try {
            $result = $api->getSignedUrl($agent->elevenlabs_agent_id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => 'Failed to get signed URL: '.$e->getMessage()], 502);
        }

        return response()->json(['signed_url' => $result['signed_url'] ?? null]);
    }

    public function knowledgeBaseIndex(Request $request): JsonResponse
    {
        Gate::authorize('manageAgents');
        $api = $this->requireApiService($request);
        if ($api instanceof JsonResponse) {
            return $api;
        }

        try {
            $result = $api->listKnowledgeBase(['page_size' => 100]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => 'Failed to list knowledge base: '.$e->getMessage()], 502);
        }

        return response()->json($result);
    }

    public function knowledgeBaseStoreFile(Request $request): JsonResponse
    {
        Gate::authorize('manageAgents');
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        $api = $this->requireApiService($request);
        if ($api instanceof JsonResponse) {
            return $api;
        }

        try {
            $result = $api->createKnowledgeBaseFromFile($request->file('file'), $validated['name'] ?? null);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => 'Failed to upload document: '.$e->getMessage()], 502);
        }

        return response()->json($result);
    }

    public function knowledgeBaseStoreUrl(Request $request): JsonResponse
    {
        Gate::authorize('manageAgents');
        $validated = $request->validate([
            'url' => ['required', 'url', 'max:2000'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        $api = $this->requireApiService($request);
        if ($api instanceof JsonResponse) {
            return $api;
        }

        try {
            $result = $api->createKnowledgeBaseFromUrl($validated['url'], $validated['name'] ?? null);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => 'Failed to add URL: '.$e->getMessage()], 502);
        }

        return response()->json($result);
    }

    public function knowledgeBaseStoreText(Request $request): JsonResponse
    {
        Gate::authorize('manageAgents');
        $validated = $request->validate([
            'text' => ['required', 'string', 'max:50000'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        $api = $this->requireApiService($request);
        if ($api instanceof JsonResponse) {
            return $api;
        }

        try {
            $result = $api->createKnowledgeBaseFromText($validated['text'], $validated['name'] ?? null);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => 'Failed to add text: '.$e->getMessage()], 502);
        }

        return response()->json($result);
    }
}
