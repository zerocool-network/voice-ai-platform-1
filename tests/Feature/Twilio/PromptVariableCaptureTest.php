<?php

namespace Tests\Feature\Twilio;

use App\Domain\Flow\Services\AiServiceInterface;
use App\Domain\Flow\Services\FlowTemplates;
use App\Domain\Flow\Services\PromptInputCapture;
use App\Http\Middleware\ValidateTwilioRequest;
use App\Infrastructure\Persistence\Eloquent\Call\CallModel;
use Database\Factories\FlowModelFactory;
use Database\Factories\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Testing\TestResponse;
use Mockery;
use Tests\TestCase;

class PromptVariableCaptureTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = '+14155552001';

    private string $callSid;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateTwilioRequest::class);
        config(['twilio.webhook_base_url' => 'https://example.test']);
        $this->callSid = 'CA'.str_repeat('9', 32);
    }

    public function test_dtmf_answer_is_stored_under_the_configured_variable(): void
    {
        $this->startCall(FlowTemplates::appointmentReminder()['config'], startStep: 'confirm');

        $this->step(['Digits' => '2'])->assertOk();

        $this->assertSame('2', $this->callContext()['response'] ?? null);
        $this->assertSame('2', $this->callContext()['digits'] ?? null);
        $this->assertSame('handle', $this->currentStep());
    }

    public function test_capitalized_speech_answer_routes_the_template_condition(): void
    {
        $this->startCall(FlowTemplates::knowledgeBase()['config'], startStep: 'follow_up');

        $this->step(['SpeechResult' => 'Yes.'])->assertOk();
        $this->step()->assertOk();

        $this->assertSame('Yes.', $this->callContext()['more_help'] ?? null);
        $this->assertSame('gather_question', $this->currentStep());
    }

    public function test_silence_clears_the_previous_answer_instead_of_reusing_it(): void
    {
        $this->startCall(FlowTemplates::knowledgeBase()['config'], startStep: 'follow_up');
        CallModel::query()->where('call_sid', $this->callSid)->firstOrFail()
            ->update(['context' => ['more_help' => 'Yes.', 'speech' => 'Yes.', 'input' => 'Yes.', 'crm_id' => '42']]);

        $this->step()->assertOk();
        $this->step()->assertOk();

        $this->assertSame(['crm_id' => '42'], Arr::except($this->callContext(), PromptInputCapture::UNANSWERED_KEY));
        $this->assertSame('goodbye', $this->currentStep());
    }

    public function test_ai_assistant_template_ends_the_call_when_the_caller_says_goodbye(): void
    {
        $this->startCall(FlowTemplates::aiAssistant()['config'], startStep: 'gather_input');

        $this->step(['SpeechResult' => 'Goodbye.'])->assertOk();
        $this->step()->assertOk();

        $this->assertSame('goodbye', $this->currentStep());
        $this->step()->assertOk()->assertSee('<Hangup', false);
    }

    public function test_repeated_silence_ends_the_call_instead_of_looping_through_the_ai(): void
    {
        $ai = Mockery::mock(AiServiceInterface::class);
        $ai->shouldReceive('chat')->twice()->andReturn('Sigo aquí.');
        $this->app->instance(AiServiceInterface::class, $ai);
        $this->startCall(FlowTemplates::aiAssistant()['config'], startStep: 'gather_input');

        foreach ([1, 2] as $_) {
            $this->silentRound();
        }

        $this->step()->assertOk()
            ->assertSee(trans('speech.no_input_goodbye', locale: 'en'))
            ->assertSee('<Hangup', false);
        $this->assertSame('completed', CallModel::query()->where('call_sid', $this->callSid)->firstOrFail()->status);
    }

    public function test_an_answer_resets_the_silence_count(): void
    {
        $ai = Mockery::mock(AiServiceInterface::class);
        $ai->shouldReceive('chat')->andReturn('Claro.');
        $this->app->instance(AiServiceInterface::class, $ai);
        $this->startCall(FlowTemplates::aiAssistant()['config'], startStep: 'gather_input');

        $this->silentRound();
        $this->silentRound();
        $this->step(['SpeechResult' => 'Quiero información'])->assertOk();

        $this->assertArrayNotHasKey(PromptInputCapture::UNANSWERED_KEY, $this->callContext());
    }

    /** Silence on the prompt, then follow the flow back to the same prompt. */
    private function silentRound(): void
    {
        for ($hop = 0; $hop < 5; $hop++) {
            $this->step()->assertOk()->assertDontSee('<Hangup', false);

            if ($this->currentStep() === 'gather_input') {
                return;
            }
        }

        $this->fail('The flow never returned to the prompt.');
    }

    /** @param array<string, mixed> $config */
    private function startCall(array $config, string $startStep): void
    {
        $config['start_step'] = $startStep;

        FlowModelFactory::new()->withPhone(self::PHONE)->create([
            'tenant_id' => TenantFactory::new()->create()->id,
            'config' => $config,
        ]);

        $this->post('/twilio/inbound', [
            'CallSid' => $this->callSid,
            'From' => '+15551234567',
            'To' => self::PHONE,
        ])->assertOk();
    }

    /** @param array<string, string> $input */
    private function step(array $input = []): TestResponse
    {
        return $this->post('/twilio/step', ['CallSid' => $this->callSid, ...$input]);
    }

    /** @return array<string, mixed> */
    private function callContext(): array
    {
        return CallModel::query()->where('call_sid', $this->callSid)->firstOrFail()->context ?? [];
    }

    private function currentStep(): ?string
    {
        return CallModel::query()->where('call_sid', $this->callSid)->firstOrFail()->current_step;
    }
}
