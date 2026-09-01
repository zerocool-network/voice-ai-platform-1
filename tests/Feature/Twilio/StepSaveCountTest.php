<?php

namespace Tests\Feature\Twilio;

use App\Domain\Flow\Services\AiServiceInterface;
use App\Http\Middleware\ValidateTwilioRequest;
use App\Infrastructure\Persistence\Eloquent\Call\CallModel;
use Database\Factories\FlowModelFactory;
use Database\Factories\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class StepSaveCountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance(AiServiceInterface::class, new class implements AiServiceInterface
        {
            public function chat(array $messages, float $temperature = 0.7, int $maxTokens = 512): string
            {
                return 'Mock AI response.';
            }
        });
        $this->withoutMiddleware(ValidateTwilioRequest::class);
    }

    public function test_step_advancing_saves_call_exactly_once(): void
    {
        $tenant = TenantFactory::new()->create();
        $flow = FlowModelFactory::new()->withPhone('+14159309192')->create([
            'tenant_id' => $tenant->id,
            'config' => [
                'start_step' => 'confirm',
                'steps' => [
                    'confirm' => [
                        'id' => 'confirm',
                        'type' => 'gather',
                        'config' => [
                            'num_digits' => 1,
                            'options' => ['1' => 'sales'],
                            'text' => 'Press 1',
                        ],
                        'next' => 'hangup',
                    ],
                    'sales' => ['id' => 'sales', 'type' => 'say', 'config' => ['text' => 'Connecting to sales'], 'next' => 'hangup'],
                    'hangup' => ['id' => 'hangup', 'type' => 'hangup'],
                ],
            ],
        ]);

        $callSid = 'CA'.str_repeat('a', 32);
        CallModel::create([
            'id' => Str::uuid()->toString(),
            'tenant_id' => $tenant->id,
            'flow_id' => $flow->id,
            'call_sid' => $callSid,
            'from_number' => '+15551234567',
            'to_number' => '+14159309192',
            'status' => 'in_progress',
            'current_step' => 'confirm',
            'duration_seconds' => 0,
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->post('/twilio/step', ['CallSid' => $callSid, 'Digits' => '1']);

        $response->assertOk();
        $response->assertSee('Connecting to sales', false);

        $saves = collect(DB::getQueryLog())
            ->filter(fn ($q) => Str::contains(Str::lower(ltrim($q['query'])), 'update ') && Str::contains($q['query'], 'calls'))
            ->count();

        $this->assertSame(1, $saves, 'A single step transition must persist the call exactly once');
        $this->assertDatabaseHas('calls', ['call_sid' => $callSid, 'current_step' => 'sales']);
    }
}
