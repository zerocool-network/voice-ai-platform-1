<?php

namespace Tests\Feature\Twilio;

use App\Application\Flow\Services\TwilioPublicUrl;
use App\Domain\Flow\Services\AiServiceInterface;
use App\Http\Middleware\ValidateTwilioRequest;
use App\Infrastructure\Persistence\Eloquent\Call\CallLogModel;
use App\Infrastructure\Persistence\Eloquent\Call\CallModel;
use Database\Factories\FlowModelFactory;
use Database\Factories\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyzePassThroughTest extends TestCase
{
    use RefreshDatabase;

    public function test_analyze_with_successor_only_redirects_and_does_not_claim_analysis_ran(): void
    {
        $this->app->instance(AiServiceInterface::class, new class implements AiServiceInterface
        {
            public function chat(array $messages, float $temperature = 0.7, int $maxTokens = 512): string
            {
                return 'Mock AI response.';
            }
        });

        $this->withoutMiddleware(ValidateTwilioRequest::class);

        $tenant = TenantFactory::new()->create();
        FlowModelFactory::new()
            ->withPhone('+14159309193')
            ->create([
                'tenant_id' => $tenant->id,
                'config' => [
                    'start_step' => 'analyze',
                    'steps' => [
                        'analyze' => ['id' => 'analyze', 'type' => 'analyze', 'config' => [], 'next' => 'hangup'],
                        'hangup' => ['id' => 'hangup', 'type' => 'hangup'],
                    ],
                ],
            ]);

        $callSid = 'CA'.str_repeat('a', 32);

        $response = $this->post('/twilio/inbound', [
            'CallSid' => $callSid,
            'From' => '+15551234567',
            'To' => '+14159309193',
        ]);

        $response->assertOk();
        $content = (string) $response->getContent();

        $this->assertStringContainsString('<Redirect>'.TwilioPublicUrl::to('/twilio/step').'</Redirect>', $content);
        $this->assertStringNotContainsString('<Say', $content);
        $this->assertDoesNotMatchRegularExpression('/analys[ie]s (ran|complete|completed)/i', $content);

        $call = CallModel::query()->where('call_sid', $callSid)->first();
        $this->assertNotNull($call);
        $this->assertSame(
            0,
            CallLogModel::query()
                ->where('call_id', $call->id)
                ->where(function ($query): void {
                    $query->where('output', 'like', '%analys%')
                        ->orWhere('step_type', 'analyze');
                })
                ->count(),
        );
    }
}
