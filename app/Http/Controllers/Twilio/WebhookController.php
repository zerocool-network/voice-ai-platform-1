<?php

namespace App\Http\Controllers\Twilio;

use App\Application\Call\DTOs\InboundCallData;
use App\Application\Call\UseCases\HandleInboundCall;
use App\Application\Flow\Services\FlowExecutor;
use App\Application\Flow\Services\FlowSpeechLocale;
use App\Application\Flow\Services\TwilioPublicUrl;
use App\Application\Webhook\Services\WebhookDispatcher;
use App\Domain\Call\Repositories\CallRepositoryInterface;
use App\Domain\Flow\Repositories\FlowRepositoryInterface;
use App\Domain\Flow\Services\PromptInputCapture;
use App\Events\CallUpdated;
use App\Http\Controllers\Controller;
use App\Infrastructure\Persistence\Eloquent\Call\CallModel;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use App\Jobs\DownloadAndEncryptRecording;
use App\Jobs\Integrations\SyncCallToHubSpotJob;
use App\Jobs\TranscribeRecording;
use App\Services\ConsumptionRecorder;
use App\Services\TwilioRequestOwner;
use App\Services\UsageTrackingService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Twilio\TwiML\VoiceResponse;

class WebhookController extends Controller
{
    public function __construct(
        private readonly HandleInboundCall $handleInboundCall,
        private readonly FlowRepositoryInterface $flowRepository,
        private readonly CallRepositoryInterface $callRepository,
        private readonly FlowExecutor $flowExecutor,
        private readonly WebhookDispatcher $webhookDispatcher,
        private readonly UsageTrackingService $usageTracker,
        private readonly ConsumptionRecorder $consumptionRecorder,
        private readonly PromptInputCapture $promptInputCapture,
        private readonly TwilioRequestOwner $requestOwner,
    ) {}

    public function inbound(Request $request): Response
    {
        try {
            $tenantModel = $this->resolveTenant($request);
            $speechLocale = $this->resolveSpeechLocale($request, $tenantModel);

            if ($tenantModel !== null) {
                $dp = $tenantModel->data_protection;
                if (($dp['consent_required'] ?? false)) {
                    $say = FlowSpeechLocale::sayAttributes($speechLocale);
                    $response = new VoiceResponse;
                    $gather = $response->gather([
                        'action' => $this->consentCallbackUrl($request),
                        'numDigits' => 1,
                        'timeout' => 5,
                    ]);
                    $gather->say($dp['consent_message'] ?: FlowSpeechLocale::speak($speechLocale, 'speech.consent_default'), $say);
                    $gather->say(FlowSpeechLocale::speak($speechLocale, 'speech.consent_prompt'), $say);
                    $response->say(FlowSpeechLocale::speak($speechLocale, 'speech.consent_timeout'), $say);
                    $response->hangup();

                    return $this->toResponse($response);
                }
            }

            $data = InboundCallData::fromTwilio($request->all());
            $call = $this->handleInboundCall->execute($data);

            if ($tenantModel !== null) {
                $this->usageTracker->incrementCallCount($tenantModel);
            }

            $flow = $this->flowRepository->findById($call->getFlowId() ?? '');

            if ($flow === null || ! $flow->isActive()) {
                return $this->notConfigured($speechLocale);
            }

            $startStep = $flow->config()->startStep();
            $twiml = $this->flowExecutor->executeStepXml($startStep, $flow, $call);
            $this->callRepository->save($call);

            return $this->toResponse($twiml);
        } catch (\Throwable $e) {
            Log::warning('Inbound call failed', [
                'error' => $e->getMessage(),
                'callSid' => $request->input('CallSid'),
            ]);

            return $this->notConfigured($this->resolveSpeechLocale($request, null));
        }
    }

    public function step(Request $request): Response
    {
        try {
            $callSid = $request->input('CallSid');

            if ($callSid === null) {
                return $this->notConfigured();
            }

            $call = $this->callRepository->findBySid($callSid);

            if ($call === null) {
                return $this->notConfigured();
            }

            $flowId = $call->getFlowId();

            if ($flowId === null) {
                return $this->notConfigured();
            }

            $flow = $this->flowRepository->findById($flowId);

            if ($flow === null) {
                return $this->notConfigured();
            }

            $currentStepId = $call->currentStep();

            if ($currentStepId === null) {
                return $this->notConfigured($flow->language());
            }

            $currentStep = $flow->config()->getStep($currentStepId);

            if ($currentStep === null) {
                return $this->notConfigured($flow->language());
            }

            $digits = $request->input('Digits');
            $speech = $request->input('SpeechResult');
            $variables = $this->promptInputCapture->capture($currentStep, $digits, $speech, $call->context());

            $call->setContext($variables);
            $this->callRepository->save($call);

            if ($this->promptInputCapture->silenceLimitReached($currentStep, $variables)) {
                $call->markCompleted();
                $this->callRepository->save($call);

                return $this->toResponse($this->flowExecutor->noInputGoodbye($flow));
            }

            $nextStepId = $this->flowExecutor->determineNextStep($currentStep, $digits, $variables);

            if ($nextStepId === null) {
                $call->markCompleted();
                $this->callRepository->save($call);

                $response = new VoiceResponse;
                $response->hangup();

                return $this->toResponse($response);
            }

            $call->setCurrentStep($nextStepId);
            $this->callRepository->save($call);

            $twiml = $this->flowExecutor->executeStepXml($nextStepId, $flow, $call);
            $this->callRepository->save($call);

            return $this->toResponse($twiml);
        } catch (\Throwable $e) {
            Log::warning('Step processing failed', [
                'error' => $e->getMessage(),
                'callSid' => $request->input('CallSid'),
            ]);

            return $this->notConfigured();
        }
    }

    public function status(Request $request): void
    {
        $callSid = $request->input('CallSid');
        $callStatus = $request->input('CallStatus');

        if ($callSid !== null) {
            $call = $this->callRepository->findBySid($callSid);

            if ($call !== null) {
                if (in_array($callStatus, ['completed', 'failed', 'busy', 'no-answer'], true)) {
                    $call->markCompleted();
                    $this->callRepository->save($call);

                    $durationSeconds = $call->getDurationSeconds();
                    $minutes = max(1, (int) ceil($durationSeconds / 60));

                    $this->consumptionRecorder->record(
                        tenantId: $call->tenantId(),
                        type: 'minutes',
                        amount: $minutes,
                        callId: $call->id(),
                        flowId: $call->flowId(),
                    );
                }

                $mapped = $this->mapStatusToEvent($callStatus);

                if ($mapped !== null) {
                    $this->webhookDispatcher->dispatch($mapped, [
                        'call_sid' => (string) $call->getCallSid(),
                        'status' => $call->getStatus(),
                        'from' => (string) $call->getFromNumber(),
                        'to' => (string) $call->getToNumber(),
                        'duration_seconds' => $call->getDurationSeconds(),
                    ]);
                }

                $callModel = CallModel::find($call->id());

                if ($callModel !== null) {
                    CallUpdated::dispatch($callModel);

                    if ($callStatus === 'completed') {
                        SyncCallToHubSpotJob::dispatch($callModel->tenant_id, $callModel->id);
                    }
                }
            }
        }

        Log::info('Twilio status callback', $request->all());
    }

    private function isTwilioUrl(mixed $url): bool
    {
        if (! is_string($url)) {
            return false;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return parse_url($url, PHP_URL_SCHEME) === 'https' && str_ends_with($host, '.twilio.com');
    }

    private function mapStatusToEvent(?string $twilioStatus): ?string
    {
        return match ($twilioStatus) {
            'initiated' => 'call.initiated',
            'ringing' => 'call.in_progress',
            'in-progress' => 'call.in_progress',
            'completed' => 'call.completed',
            'failed', 'busy', 'no-answer' => 'call.failed',
            default => null,
        };
    }

    public function recording(Request $request): void
    {
        $callSid = $request->input('CallSid');
        $recordingSid = $request->input('RecordingSid');
        $recordingUrl = $request->input('RecordingUrl');
        $recordingStatus = $request->input('RecordingStatus');

        // The recording is downloaded later with stored credentials, so it must live on Twilio.
        if ($recordingUrl !== null && ! $this->isTwilioUrl($recordingUrl)) {
            Log::warning('Recording URL outside Twilio ignored', ['callSid' => $callSid]);

            return;
        }

        if ($callSid !== null && $recordingSid !== null && $recordingStatus === 'completed') {
            $call = $this->callRepository->findBySid($callSid);

            if ($call !== null) {
                $call->setRecordingSid($recordingSid);
                $call->setRecordingUrl($recordingUrl);
                $this->callRepository->save($call);

                $callModel = CallModel::find($call->id());

                if ($callModel !== null && $recordingUrl !== null) {
                    DownloadAndEncryptRecording::dispatch($callModel, $recordingUrl);
                    TranscribeRecording::dispatch($callModel)->delay(now()->addSeconds(10));
                }

                Log::info('Recording stored', [
                    'callSid' => $callSid,
                    'recordingSid' => $recordingSid,
                ]);
            }
        }
    }

    public function gather(Request $request): Response
    {
        return $this->step($request);
    }

    public function consentCallback(Request $request): Response
    {
        $tenantModel = $this->resolveTenant($request);
        $speechLocale = $this->resolveSpeechLocale($request, $tenantModel);
        $say = FlowSpeechLocale::sayAttributes($speechLocale);

        $digits = $request->input('Digits');

        if ($digits === '1') {
            activity()
                ->event('consent_granted')
                ->withProperties([
                    'tenant_id' => $tenantModel?->id,
                    'caller' => $request->input('From'),
                    'call_sid' => $request->input('CallSid'),
                ])
                ->log('Call recording consent granted');

            $data = InboundCallData::fromTwilio($request->all());
            $call = $this->handleInboundCall->execute($data);

            $flow = $this->flowRepository->findById($call->getFlowId() ?? '');

            if ($flow === null || ! $flow->isActive()) {
                return $this->notConfigured($speechLocale);
            }

            $startStep = $flow->config()->startStep();
            $twiml = $this->flowExecutor->executeStepXml($startStep, $flow, $call);
            $this->callRepository->save($call);

            return $this->toResponse($twiml);
        }

        activity()
            ->event('consent_declined')
            ->withProperties([
                'tenant_id' => $tenantModel?->id,
                'caller' => $request->input('From'),
                'call_sid' => $request->input('CallSid'),
            ])
            ->log('Call recording consent declined');

        $response = new VoiceResponse;
        $response->say(FlowSpeechLocale::speak($speechLocale, 'speech.goodbye'), $say);
        $response->hangup();

        return $this->toResponse($response);
    }

    private function notConfigured(?string $locale = null): Response
    {
        $response = new VoiceResponse;
        $response->say(
            FlowSpeechLocale::speak($locale, 'speech.not_configured'),
            FlowSpeechLocale::sayAttributes($locale),
        );
        $response->hangup();

        return $this->toResponse($response);
    }

    private function resolveTenant(Request $request): ?TenantModel
    {
        // The flow's owner comes first: consent and usage must follow the flow that runs.
        $owner = $this->requestOwner->forFlow($request);

        if ($owner !== null) {
            return $owner;
        }

        foreach (['To', 'From'] as $field) {
            $number = $request->input($field);

            if (is_string($number) && $number !== '') {
                $tenant = TenantModel::where('settings->twilio_phone_number', $number)->first();

                if ($tenant !== null) {
                    return $tenant;
                }
            }
        }

        return null;
    }

    private function consentCallbackUrl(Request $request): string
    {
        $url = TwilioPublicUrl::to('/twilio/consent-callback');
        $flowId = $request->input('flow_id');

        if (is_string($flowId) && $flowId !== '') {
            return $url.'?flow_id='.urlencode($flowId);
        }

        return $url;
    }

    private function resolveSpeechLocale(Request $request, ?TenantModel $tenantModel): string
    {
        $flowId = $request->input('flow_id');

        if (is_string($flowId) && $flowId !== '') {
            $flow = $this->flowRepository->findById($flowId);

            if ($flow !== null) {
                return $flow->language();
            }
        }

        $toNumber = $request->input('To');

        if (is_string($toNumber) && $toNumber !== '') {
            $flow = $this->flowRepository->findByPhoneNumber($toNumber);

            if ($flow !== null) {
                return $flow->language();
            }
        }

        $fromNumber = $request->input('From');

        if (is_string($fromNumber) && $fromNumber !== '') {
            $flow = $this->flowRepository->findByPhoneNumber($fromNumber);

            if ($flow !== null) {
                return $flow->language();
            }
        }

        $settings = $tenantModel->settings ?? [];
        $tenantLang = $settings['default_language'] ?? null;

        return FlowSpeechLocale::bcp47(is_string($tenantLang) ? $tenantLang : null);
    }

    private function toResponse(VoiceResponse|string $response): Response
    {
        // Twilio 12100: no leading whitespace before <?xml
        return response(ltrim((string) $response))->header('Content-Type', 'text/xml');
    }
}
