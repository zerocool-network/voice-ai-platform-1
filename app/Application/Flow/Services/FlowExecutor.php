<?php

namespace App\Application\Flow\Services;

use App\Domain\Call\Entities\Call;
use App\Domain\Flow\Entities\Flow;
use App\Domain\Flow\Services\AiServiceInterface;
use App\Domain\Flow\Services\JsonTemplate;
use App\Domain\Knowledge\Services\KnowledgeRetrievalService;
use App\Domain\Knowledge\Services\RetrievalType;
use App\Domain\Voice\Services\VoiceAgentGateway;
use App\Enums\HubSpotFlowAction;
use App\Enums\IntegrationProvider;
use App\Enums\IntegrationStatus;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use App\Jobs\Integrations\RunHubSpotFlowActionJob;
use App\Jobs\Integrations\SyncCallToHubSpotJob;
use App\Services\ConsumptionRecorder;
use App\Services\ConversationMemoryService;
use App\Services\Integrations\IntegrationConnectionService;
use App\Services\Integrations\N8n\N8nPublicApiClient;
use App\Services\McpToolService;
use Illuminate\Support\Facades\Http;
use Psr\Log\LoggerInterface;
use Twilio\TwiML\VoiceResponse;

/**
 * @phpstan-type FlowStep array{id: string, type: string, config: array<string, mixed>, next: string|null}
 */
class FlowExecutor
{
    use SharedFlowLogic {
        evaluateExpression as private evaluateSharedExpression;
        resolveVariables as private resolveSharedVariables;
    }

    /** @var array<string, mixed> */
    private array $runtimeVariables = [];

    /** @var array{language: string, voice: string} */
    private array $sayAttributes = [
        'language' => 'en-US',
        'voice' => 'Polly.Joanna',
    ];

    public function __construct(
        private readonly AiServiceInterface $aiService,
        private readonly KnowledgeRetrievalService $knowledgeRetrieval,
        private readonly ConversationMemoryService $memoryService,
        private readonly ?McpToolService $mcpToolService = null,
        private readonly ?LoggerInterface $logger = null,
        private readonly ?ConsumptionRecorder $consumptionRecorder = null,
        private readonly ?WebhookDestinationGuard $webhookDestinationGuard = null,
        private readonly ?VoiceAgentGateway $voiceAgentGateway = null,
        private readonly ?VoiceAgentCallContext $voiceAgentCallContext = null,
        private readonly JsonTemplate $jsonTemplate = new JsonTemplate,
    ) {}

    public function executeStepXml(string $stepId, Flow $flow, ?Call $call = null): string
    {
        $this->sayAttributes = FlowSpeechLocale::sayAttributes($flow->language());
        $this->bindRuntimeContext($flow, $call);

        $step = $flow->config()->getStep($stepId);

        if ($step === null) {
            return (string) $this->errorResponse('Sorry, step not found.');
        }

        if (($step['type'] ?? '') === 'voice_agent') {
            return $this->voiceAgentTwiml($step, $flow, $call);
        }

        return (string) $this->executeStep($stepId, $flow, $call);
    }

    /** @return array<string, mixed> */
    protected function sharedVariables(): array
    {
        return $this->runtimeVariables;
    }

    public function executeStep(string $stepId, Flow $flow, ?Call $call = null): VoiceResponse
    {
        $this->sayAttributes = FlowSpeechLocale::sayAttributes($flow->language());
        $this->bindRuntimeContext($flow, $call);

        $this->logger?->info('FlowExecutor speech locale', [
            'flow_id' => $flow->id(),
            'step_id' => $stepId,
            'language' => $this->sayAttributes['language'],
            'voice' => $this->sayAttributes['voice'],
        ]);

        $step = $flow->config()->getStep($stepId);

        if ($step === null) {
            return $this->errorResponse('Sorry, step not found.');
        }

        $stepType = $step['type'] ?? '';

        return match ($stepType) {
            'say' => $this->sayStep($step, $flow),
            'gather', 'ask' => $this->askStep($step, $flow),
            'llm' => $this->llmStep($step, $flow, $call),
            'condition' => $this->conditionStep($step, $flow, $call),
            'goto' => $this->gotoStep($step, $flow),
            'transfer' => $this->transferStep($step, $call),
            'knowledge' => $this->knowledgeStep($step, $flow, $call),
            'webhook' => $this->webhookStep($step, $flow, $call),
            'mcp_tool' => $this->mcpToolStep($step, $flow, $call),
            'n8n_trigger' => $this->n8nTriggerStep($step, $flow, $call),
            'hubspot' => $this->hubspotStep($step, $flow, $call),
            'hangup' => $this->hangupStep(),
            'voice_agent' => $this->voiceAgentUnavailable($flow),
            'analyze' => $this->analyzeStep($step, $flow, $call),
            'memory' => $this->memoryStep($step, $flow, $call),
            default => throw new \RuntimeException("Unknown step type: {$stepType}"),
        };
    }

    /**
     * @param  FlowStep  $step
     * @param  array<string, mixed>  $variables
     */
    public function determineNextStep(array $step, ?string $digits, array $variables = []): ?string
    {
        $this->runtimeVariables = $variables;

        $stepType = $step['type'];
        $config = $step['config'];

        return match ($stepType) {
            'condition' => $this->evaluateCondition($config),
            'goto' => $config['target'] ?? $step['next'] ?? null,
            'transfer', 'hangup', 'voice_agent' => null,
            default => $this->resolveNextByDigits($step, $digits),
        };
    }

    protected function evaluateExpression(string $expression): bool
    {
        $normalized = trim($expression);

        if ($normalized === '') {
            return true;
        }

        if (! str_contains($normalized, '{{')) {
            $normalized = '{{'.$normalized.'}}';
        }

        return $this->evaluateSharedExpression($normalized);
    }

    /** @param FlowStep $step */
    private function sayStep(array $step, Flow $flow): VoiceResponse
    {
        $response = new VoiceResponse;
        $text = $step['config']['text'] ?? '';

        $resolved = $this->resolveFlowVariables($text, $flow);
        $this->speak($response, $resolved);

        $next = $step['next'] ?? null;
        if ($next !== null) {
            $response->redirect(TwilioPublicUrl::to('/twilio/step'));
        }

        return $response;
    }

    /** @param FlowStep $step */
    private function askStep(array $step, Flow $flow): VoiceResponse
    {
        $response = new VoiceResponse;
        $config = $step['config'];
        $prompt = $config['prompt'] ?? $config['text'] ?? '';
        $timeout = (int) ($config['timeoutSec'] ?? $config['timeout_seconds'] ?? 5);
        $inputType = $config['inputType'] ?? 'dtmf';
        $numDigits = (int) ($config['num_digits'] ?? 1);
        $language = FlowSpeechLocale::bcp47($flow->language());

        if ($inputType === 'speech') {
            $gather = $response->gather([
                'input' => 'speech',
                'timeout' => $timeout,
                'action' => TwilioPublicUrl::to('/twilio/step'),
                'method' => 'POST',
                'speechTimeout' => 'auto',
                'language' => $language,
            ]);

            if ($prompt !== '') {
                $this->speak($gather, $prompt);
            }

            $response->redirect(TwilioPublicUrl::to('/twilio/step'));
        } else {
            $gather = $response->gather([
                'numDigits' => $numDigits,
                'timeout' => $timeout,
                'action' => TwilioPublicUrl::to('/twilio/step'),
                'method' => 'POST',
            ]);

            if ($prompt !== '') {
                $this->speak($gather, $prompt);
            }

            $response->redirect(TwilioPublicUrl::to('/twilio/step'));
        }

        return $response;
    }

    /** @param FlowStep $step */
    private function llmStep(array $step, Flow $flow, ?Call $call): VoiceResponse
    {
        $response = new VoiceResponse;
        $config = $step['config'];
        $systemPrompt = $config['systemPrompt'] ?? $config['system_prompt'] ?? 'You are a helpful AI voice assistant.';
        $temperature = (float) ($config['temperature'] ?? 0.7);

        $context = $this->buildLlmContext($flow, $call);
        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $context],
        ];

        $this->logger?->debug('FlowExecutor LLM call', ['messages' => $messages]);

        try {
            $llmText = $this->aiService->chat($messages, $temperature);
            $this->recordLlmConsumption($flow, $call, $messages, $llmText);
        } catch (\Throwable $e) {
            $this->logger?->warning('FlowExecutor LLM failed', ['error' => $e->getMessage()]);
            $llmText = FlowSpeechLocale::speak($flow->language(), 'speech.llm_trouble');
        }

        $this->speak($response, $llmText);

        $next = $step['next'] ?? null;
        if ($next !== null) {
            $response->redirect(TwilioPublicUrl::to('/twilio/step'));
        }

        return $response;
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     */
    private function recordLlmConsumption(Flow $flow, ?Call $call, array $messages, string $llmText): void
    {
        if ($this->consumptionRecorder === null) {
            return;
        }

        $inputTokens = $this->estimateTokens($messages);
        $outputTokens = str_word_count($llmText);

        $this->consumptionRecorder->record(
            tenantId: $flow->tenantId(),
            type: 'llm_input_tokens',
            amount: $inputTokens,
            callId: $call?->id(),
            flowId: $flow->id(),
        );
        $this->consumptionRecorder->record(
            tenantId: $flow->tenantId(),
            type: 'llm_output_tokens',
            amount: $outputTokens,
            callId: $call?->id(),
            flowId: $flow->id(),
        );
    }

    /** @param array<int, array{role: string, content: string}> $messages */
    private function estimateTokens(array $messages): int
    {
        $text = implode(' ', array_column($messages, 'content'));

        return str_word_count($text);
    }

    /** @param FlowStep $step */
    private function conditionStep(array $step, Flow $flow, ?Call $call): VoiceResponse
    {
        $response = new VoiceResponse;

        $branchId = $this->evaluateCondition($step['config']);
        $redirectStep = $branchId ?? $step['next'] ?? null;

        if ($redirectStep !== null) {
            $this->logger?->debug("FlowExecutor condition -> {$redirectStep}");

            $response->redirect(TwilioPublicUrl::to('/twilio/step'));

            return $response;
        }

        $this->speak($response, 'Condition not resolved.');
        $response->hangup();

        return $response;
    }

    /** @param FlowStep $step */
    private function gotoStep(array $step, Flow $flow): VoiceResponse
    {
        $response = new VoiceResponse;
        $config = $step['config'];
        $target = $config['target'] ?? $step['next'] ?? null;

        if ($target !== null) {
            $response->redirect(TwilioPublicUrl::to('/twilio/step'));
        } else {
            $this->speak($response, 'No target specified.');
            $response->hangup();
        }

        return $response;
    }

    /** @param FlowStep $step */
    private function transferStep(array $step, ?Call $call): VoiceResponse
    {
        $response = new VoiceResponse;
        $config = $step['config'];
        $destination = $config['destination'] ?? 'number';
        $value = $config['value'] ?? $config['target'] ?? '';

        if ($value === '') {
            $this->speak($response, 'No destination configured.');
            $response->hangup();
        } else {
            if ($destination === 'sip') {
                $dial = $response->dial('');
                $dial->sip($value);
            } else {
                $response->dial($value);
            }

            // The status callback later marks the call completed, so keep the transfer in the context as well.
            $call?->markTransferred();
            $call?->updateContext(['transferred' => true]);
        }

        return $response;
    }

    /** @param FlowStep $step */
    private function knowledgeStep(array $step, Flow $flow, ?Call $call): VoiceResponse
    {
        $response = new VoiceResponse;
        $config = $step['config'];
        $queryRaw = $config['query'] ?? '';
        $topK = (int) ($config['topK'] ?? 5);
        $retrievalType = $config['retrievalType'] ?? 'semantic';
        $resourceType = $config['resourceType'] ?? null;
        $systemPrompt = $config['systemPrompt'] ?? 'You are a helpful voice assistant. Use the knowledge context below to answer concisely in a spoken-friendly way.';

        if ($queryRaw === '') {
            $this->speak($response, 'Knowledge step has no query configured.');
            $next = $step['next'] ?? null;
            if ($next !== null) {
                $response->redirect(TwilioPublicUrl::to('/twilio/step'));
            }

            return $response;
        }

        $query = $this->resolveFlowVariables($queryRaw, $flow);
        $callContext = $call?->context() ?? [];
        $query = preg_replace_callback(
            '/\{\{(\w+)\}\}/',
            fn ($m) => $callContext[$m[1]] ?? $m[0],
            $query,
        );

        try {
            $result = $this->knowledgeRetrieval->retrieve(
                tenantId: $flow->id(),
                query: $query,
                topK: $topK,
                resourceType: $resourceType ?: null,
                type: RetrievalType::tryFrom($retrievalType) ?? RetrievalType::Semantic,
            );

            $contextText = $result->contextText;

            if (trim($contextText) === '') {
                $this->speak($response, 'I could not find any relevant information.');
            } else {
                $messages = [
                    ['role' => 'system', 'content' => $systemPrompt."\n\n## Knowledge Context\n{$contextText}"],
                    ['role' => 'user', 'content' => $query],
                ];

                try {
                    $aiResponse = $this->aiService->chat($messages);
                    $this->recordLlmConsumption($flow, $call, $messages, $aiResponse);
                    $this->speak($response, $aiResponse);
                } catch (\Throwable $e) {
                    $this->logger?->warning('FlowExecutor knowledge AI failed', ['error' => $e->getMessage()]);
                    $this->speak($response, 'I found information but encountered an error processing it.');
                }
            }
        } catch (\Throwable $e) {
            $this->logger?->warning('FlowExecutor knowledge retrieval failed', [
                'query' => $query,
                'error' => $e->getMessage(),
            ]);
            $this->speak($response, 'I encountered an error looking up information.');
        }

        $next = $step['next'] ?? null;
        if ($next !== null) {
            $response->redirect(TwilioPublicUrl::to('/twilio/step'));
        }

        return $response;
    }

    /** @param FlowStep $step */
    private function webhookStep(array $step, Flow $flow, ?Call $call): VoiceResponse
    {
        $response = new VoiceResponse;
        $config = $step['config'];
        $url = $config['url'] ?? '';
        $method = strtoupper($config['method'] ?? 'POST');
        $bodyRaw = $config['body'] ?? '';

        if ($url === '') {
            $this->speak($response, FlowSpeechLocale::speak($flow->language(), 'speech.webhook_not_configured'));
            $response->redirect(TwilioPublicUrl::to('/twilio/step'));

            return $response;
        }

        $guard = $this->webhookDestinationGuard ?? new WebhookDestinationGuard;

        if (! $guard->allows($url)) {
            $this->logger?->warning('FlowExecutor webhook destination denied', [
                'url' => $url,
            ]);
            $this->speak($response, FlowSpeechLocale::speak($flow->language(), 'speech.webhook_blocked'));
            $this->redirectIfNext($response, $step);

            return $response;
        }

        $payload = in_array($method, ['GET', 'DELETE'], true) ? [] : $this->renderPayload($bodyRaw);

        if ($payload === null) {
            $this->logger?->warning('FlowExecutor webhook body is not valid JSON', [
                'flow_id' => $flow->id(),
                'step_id' => $step['id'],
            ]);
            $this->speak($response, 'Webhook request failed.');
            $this->redirectIfNext($response, $step);

            return $response;
        }

        $this->logger?->debug('FlowExecutor webhook', [
            'url' => $url,
            'method' => $method,
            'body' => $payload,
        ]);

        try {
            $http = Http::timeout(10);

            $httpResponse = match ($method) {
                'GET' => $http->get($url),
                'PUT' => $http->put($url, $payload),
                'DELETE' => $http->delete($url),
                default => $http->post($url, $payload),
            };

            $status = $httpResponse->status();
            $responseBody = $httpResponse->body();

            $this->logger?->debug('FlowExecutor webhook response', [
                'status' => $status,
                'body' => substr($responseBody, 0, 500),
            ]);

            if ($status >= 200 && $status < 300) {
                $this->speak($response, 'Webhook completed successfully.');
            } else {
                $this->speak($response, FlowSpeechLocale::speak($flow->language(), 'speech.webhook_failed', ['status' => $status]));
            }
        } catch (\Throwable $e) {
            $this->logger?->warning('FlowExecutor webhook failed', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);
            $this->speak($response, 'Webhook request failed.');
        }

        $next = $step['next'] ?? null;
        if ($next !== null) {
            $response->redirect(TwilioPublicUrl::to('/twilio/step'));
        }

        return $response;
    }

    /** @param FlowStep $step */
    private function n8nTriggerStep(array $step, Flow $flow, ?Call $call): VoiceResponse
    {
        $response = new VoiceResponse;
        $config = $step['config'];
        $workflowId = (string) ($config['workflow_id'] ?? '');

        $tenant = TenantModel::find($flow->tenantId());
        if ($tenant === null || $workflowId === '') {
            $this->speak($response, FlowSpeechLocale::speak($flow->language(), 'speech.n8n_not_configured'));
            $this->redirectIfNext($response, $step);

            return $response;
        }

        $connections = app(IntegrationConnectionService::class);
        $n8n = $connections->get($tenant, IntegrationProvider::N8n);
        $apiKey = $connections->decryptSecret($n8n['api_key'] ?? null);
        $baseUrl = $n8n['base_url'] ?? null;

        if (! is_string($apiKey) || ! is_string($baseUrl)) {
            $this->speak($response, FlowSpeechLocale::speak($flow->language(), 'speech.n8n_not_configured'));
            $this->redirectIfNext($response, $step);

            return $response;
        }

        try {
            $webhookUrl = (string) ($config['webhook_url'] ?? '');
            if ($webhookUrl !== '' && ! $this->isAllowedN8nWebhookUrl($webhookUrl, $baseUrl)) {
                $this->speak($response, FlowSpeechLocale::speak($flow->language(), 'speech.n8n_failed'));
                $this->redirectIfNext($response, $step);

                return $response;
            }

            $client = N8nPublicApiClient::fromConfig($baseUrl, $apiKey, 4);

            if ($webhookUrl === '') {
                $workflow = $client->getWorkflow($workflowId);
                if (! $workflow->successful()) {
                    $this->speak($response, FlowSpeechLocale::speak($flow->language(), 'speech.n8n_failed'));
                    $this->redirectIfNext($response, $step);

                    return $response;
                }
                $webhookUrl = $this->resolveN8nWebhookUrl($baseUrl, $workflow->json());
            }

            if ($webhookUrl === '' || ! $this->isAllowedN8nWebhookUrl($webhookUrl, $baseUrl)) {
                $this->speak($response, FlowSpeechLocale::speak($flow->language(), 'speech.n8n_failed'));
                $this->redirectIfNext($response, $step);

                return $response;
            }

            $payload = [
                'event' => 'flow.n8n_trigger',
                'workflow_id' => $workflowId,
                'call' => $call === null ? null : [
                    'id' => $call->id(),
                    'sid' => (string) $call->getCallSid(),
                    'from' => (string) $call->getFromNumber(),
                    'to' => (string) $call->getToNumber(),
                    'context' => $call->context(),
                ],
                'flow_id' => $flow->id(),
                'tenant_id' => $flow->tenantId(),
            ];

            $httpResponse = Http::timeout(8)
                ->acceptJson()
                ->withoutRedirecting()
                ->post($webhookUrl, $payload);
            if ($httpResponse->successful()) {
                $this->speak($response, FlowSpeechLocale::speak($flow->language(), 'speech.n8n_triggered'));
            } else {
                $this->speak($response, FlowSpeechLocale::speak($flow->language(), 'speech.n8n_failed'));
            }
        } catch (\Throwable $e) {
            $this->logger?->warning('n8n_trigger failed', ['error' => $e->getMessage()]);
            $this->speak($response, FlowSpeechLocale::speak($flow->language(), 'speech.n8n_failed'));
        }

        $this->redirectIfNext($response, $step);

        return $response;
    }

    private function isAllowedN8nWebhookUrl(string $webhookUrl, string $apiBaseUrl): bool
    {
        $webhookHost = parse_url($webhookUrl, PHP_URL_HOST);
        $apiHost = parse_url($apiBaseUrl, PHP_URL_HOST);
        $scheme = parse_url($webhookUrl, PHP_URL_SCHEME);

        if (! is_string($webhookHost) || $webhookHost === '' || ! is_string($apiHost) || $apiHost === '') {
            return false;
        }

        if (! in_array($scheme, ['https', 'http'], true)) {
            return false;
        }

        return strcasecmp($webhookHost, $apiHost) === 0;
    }

    /**
     * @param  array<string, mixed>|null  $workflow
     */
    private function resolveN8nWebhookUrl(string $apiBaseUrl, ?array $workflow): string
    {
        if ($workflow === null) {
            return '';
        }

        $nodes = $workflow['nodes'] ?? [];
        if (! is_array($nodes)) {
            return '';
        }

        foreach ($nodes as $node) {
            if (! is_array($node)) {
                continue;
            }
            $type = (string) ($node['type'] ?? '');
            if (! str_contains(strtolower($type), 'webhook')) {
                continue;
            }
            $path = (string) data_get($node, 'parameters.path', data_get($node, 'webhookId', ''));
            if ($path === '') {
                continue;
            }

            $origin = preg_replace('#/api/v1/?$#', '', rtrim($apiBaseUrl, '/')) ?: rtrim($apiBaseUrl, '/');

            return $origin.'/webhook/'.ltrim($path, '/');
        }

        return '';
    }

    /** @param FlowStep $step */
    private function hubspotStep(array $step, Flow $flow, ?Call $call): VoiceResponse
    {
        $response = new VoiceResponse;
        $tenant = TenantModel::find($flow->tenantId());

        if ($tenant === null || $call === null
            || app(IntegrationConnectionService::class)->status($tenant, IntegrationProvider::HubSpot) !== IntegrationStatus::Connected) {
            $this->speak($response, FlowSpeechLocale::speak($flow->language(), 'speech.hubspot_not_configured'));
            $this->redirectIfNext($response, $step);

            return $response;
        }

        $config = $step['config'];
        // Steps saved with an action that no longer exists keep doing what they always did.
        $action = HubSpotFlowAction::tryFrom((string) ($config['action'] ?? '')) ?? HubSpotFlowAction::SyncCall;
        $properties = $this->renderPayload($config['properties_json'] ?? '');

        if ($action === HubSpotFlowAction::SyncCall) {
            SyncCallToHubSpotJob::dispatch($tenant->id, $call->id(), contactOnly: true);
        } elseif ($properties === null) {
            $this->logger?->warning('HubSpot step skipped: properties are not valid JSON', ['flow_id' => $flow->id(), 'step_id' => $step['id']]);
            $this->redirectIfNext($response, $step);

            return $response;
        } else {
            RunHubSpotFlowActionJob::dispatch($tenant->id, $call->id(), (string) $call->currentStep(), $action, $properties);
        }

        $this->speak($response, FlowSpeechLocale::speak($flow->language(), 'speech.hubspot_queued'));
        $this->redirectIfNext($response, $step);

        return $response;
    }

    /** @param FlowStep $step */
    private function redirectIfNext(VoiceResponse $response, array $step): void
    {
        $next = $step['next'] ?? null;
        if ($next !== null) {
            $response->redirect(TwilioPublicUrl::to('/twilio/step'));
        }
    }

    /** @param FlowStep $step */
    private function mcpToolStep(array $step, Flow $flow, ?Call $call): VoiceResponse
    {
        $response = new VoiceResponse;
        $config = $step['config'];
        $server = (string) ($config['server'] ?? '');
        $tool = (string) ($config['tool'] ?? '');
        $variable = (string) ($config['variable'] ?? 'tool_result');
        $parametersRaw = $config['parameters'] ?? '{}';

        if ($server === '' || $tool === '') {
            $this->speak($response, FlowSpeechLocale::speak($flow->language(), 'speech.mcp_not_configured'));
            $next = $step['next'] ?? null;
            if ($next !== null) {
                $response->redirect(TwilioPublicUrl::to('/twilio/step'));
            }

            return $response;
        }

        if ($this->mcpToolService === null) {
            $this->speak($response, FlowSpeechLocale::speak($flow->language(), 'speech.mcp_unavailable'));
            $next = $step['next'] ?? null;
            if ($next !== null) {
                $response->redirect(TwilioPublicUrl::to('/twilio/step'));
            }

            return $response;
        }

        $arguments = $this->renderPayload($parametersRaw);

        if ($arguments === null) {
            $this->logger?->warning('FlowExecutor MCP parameters are not valid JSON', [
                'flow_id' => $flow->id(),
                'step_id' => $step['id'],
                'tool' => $tool,
            ]);
            $this->speak($response, FlowSpeechLocale::speak($flow->language(), 'speech.mcp_failed'));
            $this->redirectIfNext($response, $step);

            return $response;
        }

        $result = $this->mcpToolService->callTool($server, $tool, $arguments);
        $text = $result['text'];

        if ($call !== null && $variable !== '') {
            $context = $call->context();
            $context[$variable] = $text;
            $call->setContext($context);
            $this->runtimeVariables[$variable] = $text;
        }

        if ($result['isError']) {
            $this->speak($response, FlowSpeechLocale::speak($flow->language(), 'speech.mcp_failed'));
        } else {
            $spoken = $text !== '' ? mb_substr($text, 0, 240) : FlowSpeechLocale::speak($flow->language(), 'speech.mcp_success');
            $this->speak($response, $spoken);
        }

        $next = $step['next'] ?? null;
        if ($next !== null) {
            $response->redirect(TwilioPublicUrl::to('/twilio/step'));
        }

        return $response;
    }

    /** @return array<array-key, mixed>|null */
    private function renderPayload(mixed $template): ?array
    {
        $resolve = fn (string $name): mixed => $this->runtimeVariables[$name] ?? null;

        return is_array($template)
            ? $this->jsonTemplate->renderArray($template, $resolve)
            : $this->jsonTemplate->render((string) $template, $resolve);
    }

    public function noInputGoodbye(Flow $flow): VoiceResponse
    {
        $this->sayAttributes = FlowSpeechLocale::sayAttributes($flow->language());

        return $this->errorResponse(FlowSpeechLocale::speak($flow->language(), 'speech.no_input_goodbye'));
    }

    private function hangupStep(): VoiceResponse
    {
        $response = new VoiceResponse;
        $response->hangup();

        return $response;
    }

    /**
     * @param  FlowStep  $step
     */
    private function voiceAgentTwiml(array $step, Flow $flow, ?Call $call): string
    {
        $agentId = $step['config']['agent_id'] ?? '';
        $agentId = is_string($agentId) ? trim($agentId) : '';

        if ($agentId === '' || $call === null) {
            return (string) $this->voiceAgentUnavailable($flow);
        }

        $gateway = $this->voiceAgentGateway ?? app(VoiceAgentGateway::class);
        $context = $this->voiceAgentCallContext ?? app(VoiceAgentCallContext::class);
        $context->tenantId = $flow->tenantId();

        try {
            return $gateway->registerCall(
                $agentId,
                $call->fromNumber()->value(),
                $call->toNumber()->value(),
                'inbound',
            );
        } catch (\Throwable $e) {
            $this->logger?->warning('Voice agent Register Call failed', [
                'error' => $e->getMessage(),
                'flow_id' => $flow->id(),
                'step_id' => $step['id'],
            ]);

            return (string) $this->voiceAgentUnavailable($flow);
        }
    }

    private function voiceAgentUnavailable(Flow $flow): VoiceResponse
    {
        return $this->errorResponse(FlowSpeechLocale::speak($flow->language(), 'speech.voice_agent_unavailable'));
    }

    /** @param FlowStep $step */
    private function analyzeStep(array $step, Flow $flow, ?Call $call): VoiceResponse
    {
        $response = new VoiceResponse;
        $config = $step['config'];

        $this->logger?->debug('FlowExecutor analyze step', ['config' => $config]);

        $next = $step['next'] ?? null;
        if ($next !== null) {
            $response->redirect(TwilioPublicUrl::to('/twilio/step'));
        }

        return $response;
    }

    /** @param FlowStep $step */
    private function memoryStep(array $step, Flow $flow, ?Call $call): VoiceResponse
    {
        $response = new VoiceResponse;
        $config = $step['config'];

        $phoneNumber = $config['from_number'] ?? ($call?->fromNumber() ?? null);

        if (! $phoneNumber) {
            $this->logger?->warning('Memory step: no phone number available');

            return $this->sayAndContinue($response, FlowSpeechLocale::speak($flow->language(), 'speech.memory_unavailable'));
        }

        $accountSid = config('twilio.account_sid');
        $authToken = config('twilio.auth_token');

        if (! $this->memoryService->isConfigured(accountSid: $accountSid, authToken: $authToken)) {
            $this->speak($response, FlowSpeechLocale::speak($flow->language(), 'speech.memory_unavailable'));
            $this->redirectIfNext($response, $step);

            return $response;
        }

        $profile = $this->memoryService->searchProfile(
            (string) $phoneNumber,
            accountSid: $accountSid,
            authToken: $authToken,
        );

        if ($profile) {
            $recall = $this->memoryService->recallProfile(
                $profile['id'],
                accountSid: $accountSid,
                authToken: $authToken,
            );

            $traits = $profile['traits'] ?? [];
            $observationRows = is_array($recall['observations'] ?? null) ? $recall['observations'] : [];
            $observationTexts = [];

            foreach (array_slice($observationRows, 0, 5) as $observation) {
                if (is_array($observation) && isset($observation['text']) && is_string($observation['text'])) {
                    $observationTexts[] = $observation['text'];
                }
            }

            $observations = implode('; ', $observationTexts);

            if ($call) {
                $context = $call->context();
                $context['customer_name'] = $traits['name'] ?? $traits['display_name'] ?? 'valued customer';
                $context['customer_context'] = $observations;
                $context['customer_traits'] = json_encode($traits);
                $call->setContext($context);
            }
        }

        $this->redirectIfNext($response, $step);

        return $response;
    }

    /** @param FlowStep $step */
    private function resolveNextByDigits(array $step, ?string $digits): ?string
    {
        if ($digits !== null && isset($step['config']['options'][$digits])) {
            return $step['config']['options'][$digits];
        }

        return $step['next'] ?? null;
    }

    private function resolveFlowVariables(string $text, Flow $flow): string
    {
        return (string) preg_replace_callback(
            '/\{\{(\w+)\}\}/',
            function ($m) use ($flow) {
                if (array_key_exists($m[1], $this->runtimeVariables)) {
                    return (string) $this->runtimeVariables[$m[1]];
                }

                return match ($m[1]) {
                    'flow_name' => $flow->name(),
                    default => $m[0],
                };
            },
            $text,
        );
    }

    private function bindRuntimeContext(Flow $flow, ?Call $call): void
    {
        $this->runtimeVariables = array_merge(
            [
                'flow_name' => $flow->name(),
                'flow_id' => $flow->id(),
            ],
            $call === null ? [] : [
                'from_number' => $call->fromNumber()->value(),
                'to_number' => $call->toNumber()->value(),
                'call_sid' => $call->callSid()->value(),
            ],
            $call?->context() ?? [],
        );
    }

    private function buildLlmContext(Flow $flow, ?Call $call): string
    {
        $context = "Current call context:\n";
        $context .= "Flow: {$flow->name()}\n";
        $context .= "Version: {$flow->version()}\n";

        if ($call !== null) {
            $context .= "Caller: {$call->fromNumber()->value()}\n";
            $context .= "Called: {$call->toNumber()->value()}\n";

            $callContext = $call->context();
            if (! empty($callContext)) {
                $context .= "Variables:\n";
                foreach ($callContext as $key => $value) {
                    if (is_scalar($value)) {
                        $context .= "- {$key}: {$value}\n";
                    }
                }
            }
        }

        return $context;
    }

    private function errorResponse(string $message): VoiceResponse
    {
        $response = new VoiceResponse;
        $this->speak($response, $message);
        $response->hangup();

        return $response;
    }

    private function sayAndContinue(VoiceResponse $response, string $message): VoiceResponse
    {
        $this->speak($response, $message);
        $response->redirect(TwilioPublicUrl::to('/twilio/step'));

        return $response;
    }

    private function speak(object $target, string $text): void
    {
        $target->say($text, $this->sayAttributes);
    }
}
