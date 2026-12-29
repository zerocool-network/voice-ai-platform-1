<?php

namespace Tests\Feature\Web;

use App\Infrastructure\Persistence\Eloquent\Flow\FlowModel;
use App\Models\User;
use Database\Factories\FlowModelFactory;
use Database\Factories\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FlowSimulateScenarioTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake();

        $tenant = TenantFactory::new()->create();
        $this->user = User::factory()->create(['tenant_id' => $tenant->id]);
        $this->user->givePermissionTo('flows.manage');
    }

    public function test_digit_menu_follows_option_for_scenario_digit(): void
    {
        $flow = $this->createFlow([
            'start_step' => 'menu',
            'steps' => [
                'menu' => [
                    'id' => 'menu',
                    'type' => 'ask',
                    'config' => [
                        'prompt' => 'Press 1 or 2',
                        'options' => ['1' => 'sales', '2' => 'support'],
                    ],
                    'next' => 'invalid',
                ],
                'sales' => ['id' => 'sales', 'type' => 'say', 'config' => ['text' => 'Sales'], 'next' => 'end'],
                'support' => ['id' => 'support', 'type' => 'say', 'config' => ['text' => 'Support'], 'next' => 'end'],
                'invalid' => ['id' => 'invalid', 'type' => 'say', 'config' => ['text' => 'Invalid'], 'next' => 'end'],
                'end' => ['id' => 'end', 'type' => 'hangup', 'config' => []],
            ],
        ]);

        $this->actingAs($this->user)
            ->postJson("/flows/{$flow->id}/simulate", ['digits' => '2'])
            ->assertOk()
            ->assertJsonPath('results.0.step_id', 'menu')
            ->assertJsonPath('results.1.step_id', 'support')
            ->assertJsonPath('results.2.step_id', 'end');

        Http::assertNothingSent();
    }

    public function test_failed_condition_takes_else_branch(): void
    {
        $flow = $this->createFlow([
            'start_step' => 'route',
            'steps' => [
                'route' => [
                    'id' => 'route',
                    'type' => 'condition',
                    'config' => [
                        'branches' => [
                            ['label' => 'VIP', 'expression' => '{{tier == vip}}', 'next' => 'vip'],
                        ],
                        'elseNext' => 'standard',
                    ],
                    'next' => null,
                ],
                'vip' => ['id' => 'vip', 'type' => 'say', 'config' => ['text' => 'VIP'], 'next' => 'end'],
                'standard' => ['id' => 'standard', 'type' => 'say', 'config' => ['text' => 'Standard'], 'next' => 'end'],
                'end' => ['id' => 'end', 'type' => 'hangup', 'config' => []],
            ],
        ]);

        $this->actingAs($this->user)
            ->postJson("/flows/{$flow->id}/simulate", [
                'variables' => ['tier' => 'standard'],
            ])
            ->assertOk()
            ->assertJsonPath('results.1.step_id', 'standard');

        Http::assertNothingSent();
    }

    public function test_goto_loop_is_bounded_by_max_steps(): void
    {
        $flow = $this->createFlow([
            'start_step' => 'jump',
            'steps' => [
                'jump' => ['id' => 'jump', 'type' => 'goto', 'config' => ['target' => 'back'], 'next' => null],
                'back' => ['id' => 'back', 'type' => 'goto', 'config' => ['target' => 'jump'], 'next' => null],
            ],
        ]);

        $response = $this->actingAs($this->user)
            ->postJson("/flows/{$flow->id}/simulate")
            ->assertOk()
            ->assertJsonPath('errors.0.code', 'graph_missing_terminal');

        $results = $response->json('results');
        $last = $results[count($results) - 1];

        $this->assertGreaterThan(2, count($results));
        $this->assertSame('ui.simulation_max_steps', $last['output_key']);
        Http::assertNothingSent();
    }

    public function test_mocked_mcp_success_records_fixture_without_live_call(): void
    {
        $flow = $this->createFlow([
            'start_step' => 'mcp',
            'steps' => [
                'mcp' => [
                    'id' => 'mcp',
                    'type' => 'mcp_tool',
                    'config' => ['server' => 'demo', 'tool' => 'ping'],
                    'next' => 'end',
                ],
                'end' => ['id' => 'end', 'type' => 'hangup', 'config' => []],
            ],
        ]);

        $this->actingAs($this->user)
            ->postJson("/flows/{$flow->id}/simulate", [
                'mocks' => [
                    'mcp' => ['ok' => true, 'output' => 'pong-from-fixture'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('results.0.output', 'pong-from-fixture')
            ->assertJsonPath('results.0.status', 'ok');

        Http::assertNothingSent();
    }

    public function test_mocked_mcp_failure_records_error_without_live_call(): void
    {
        $flow = $this->createFlow([
            'start_step' => 'mcp',
            'steps' => [
                'mcp' => [
                    'id' => 'mcp',
                    'type' => 'mcp_tool',
                    'config' => ['server' => 'demo', 'tool' => 'ping'],
                    'next' => 'end',
                ],
                'end' => ['id' => 'end', 'type' => 'hangup', 'config' => []],
            ],
        ]);

        $this->actingAs($this->user)
            ->postJson("/flows/{$flow->id}/simulate", [
                'mocks' => [
                    'mcp' => ['ok' => false, 'error' => 'mcp-timeout'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'error')
            ->assertJsonPath('results.0.error', 'mcp-timeout')
            ->assertJsonPath('results.1.step_id', 'end');

        Http::assertNothingSent();
    }

    public function test_simulate_response_includes_validation_errors_for_invalid_graph(): void
    {
        $flow = $this->createFlow([
            'start_step' => 'welcome',
            'steps' => [
                'welcome' => ['id' => 'welcome', 'type' => 'say', 'config' => ['text' => 'Hi'], 'next' => null],
            ],
        ]);

        $this->actingAs($this->user)
            ->postJson("/flows/{$flow->id}/simulate")
            ->assertOk()
            ->assertJsonPath('errors.0.code', 'graph_missing_terminal')
            ->assertJsonStructure(['errors', 'results']);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function createFlow(array $config): FlowModel
    {
        return FlowModelFactory::new()->create([
            'tenant_id' => $this->user->tenant_id,
            'config' => $config,
        ]);
    }
}
