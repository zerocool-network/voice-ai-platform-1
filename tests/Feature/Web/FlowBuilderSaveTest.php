<?php

namespace Tests\Feature\Web;

use App\Domain\Flow\ValueObjects\FlowConfig;
use App\Infrastructure\Persistence\Eloquent\Flow\FlowModel;
use App\Models\User;
use Database\Factories\ElevenLabsAgentModelFactory;
use Database\Factories\FlowModelFactory;
use Database\Factories\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlowBuilderSaveTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $tenant = TenantFactory::new()->create();
        $this->user = User::factory()->create(['tenant_id' => $tenant->id]);
        $this->user->givePermissionTo('flows.manage');
    }

    public function test_update_persists_builder_config(): void
    {
        $flow = FlowModelFactory::new()->create([
            'tenant_id' => $this->user->tenant_id,
            'name' => 'Original',
            'version' => 1,
        ]);

        $config = [
            'start_step' => 'n1',
            'steps' => [
                'n1' => [
                    'id' => 'n1',
                    'type' => 'say',
                    'config' => ['text' => 'Hello world'],
                    'next' => 'n2',
                    'position' => ['x' => 100, 'y' => 120],
                ],
                'n2' => [
                    'id' => 'n2',
                    'type' => 'hangup',
                    'config' => [],
                    'next' => null,
                    'position' => ['x' => 200, 'y' => 120],
                ],
            ],
        ];

        $this->actingAs($this->user)
            ->patch("/flows/{$flow->id}", [
                'name' => $flow->name,
                'description' => $flow->description,
                'phone_number' => $flow->phone_number,
                'language' => 'en-US',
                'is_active' => true,
                'config' => json_encode($config),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    public function test_update_accepts_config_with_position_keys(): void
    {
        $flow = FlowModelFactory::new()->create([
            'tenant_id' => $this->user->tenant_id,
            'version' => 1,
        ]);

        $config = [
            'start_step' => 's1',
            'steps' => [
                's1' => [
                    'id' => 's1',
                    'type' => 'ask',
                    'config' => ['prompt' => 'Press 1', 'inputType' => 'dtmf', 'timeoutSec' => 10],
                    'next' => 'hangup',
                    'position' => ['x' => 40, 'y' => 40],
                ],
                'hangup' => ['id' => 'hangup', 'type' => 'hangup', 'config' => [], 'next' => null],
            ],
        ];

        $response = $this->actingAs($this->user)
            ->patch("/flows/{$flow->id}", [
                'name' => $flow->name,
                'description' => $flow->description,
                'language' => $flow->language,
                'is_active' => true,
                'config' => json_encode($config),
            ]);

        $response->assertStatus(302);

        $updated = FlowModel::findOrFail($flow->id);

        $this->assertSame('s1', $updated->config['start_step']);
        $this->assertArrayHasKey('s1', $updated->config['steps']);
        $this->assertArrayHasKey('position', $updated->config['steps']['s1']);
    }

    public function test_update_bumps_version_and_saves_version_snapshot(): void
    {
        $flow = FlowModelFactory::new()->create([
            'tenant_id' => $this->user->tenant_id,
            'version' => 2,
        ]);

        $oldConfig = $flow->config;
        FlowConfig::fromArray($oldConfig);

        $newConfig = $oldConfig;
        $newConfig['steps']['s1']['config']['text'] = 'Changed';

        $this->actingAs($this->user)
            ->patch("/flows/{$flow->id}", [
                'name' => $flow->name,
                'description' => $flow->description,
                'language' => $flow->language,
                'is_active' => true,
                'config' => json_encode($newConfig),
            ])
            ->assertRedirect();

        $updated = FlowModel::findOrFail($flow->id);
        $this->assertSame(3, $updated->version);
        $this->assertSame('Changed', $updated->config['steps']['s1']['config']['text']);
    }

    public function test_update_rejects_graph_with_missing_edge_target(): void
    {
        $flow = FlowModelFactory::new()->create([
            'tenant_id' => $this->user->tenant_id,
            'version' => 1,
        ]);
        $original = $flow->config;

        $config = [
            'start_step' => 's1',
            'steps' => [
                's1' => ['id' => 's1', 'type' => 'say', 'config' => ['text' => 'Hi'], 'next' => 'missing'],
                'hangup' => ['id' => 'hangup', 'type' => 'hangup', 'config' => []],
            ],
        ];

        $this->actingAs($this->user)
            ->patch("/flows/{$flow->id}", [
                'name' => $flow->name,
                'description' => $flow->description,
                'language' => $flow->language,
                'is_active' => true,
                'config' => json_encode($config),
            ])
            ->assertSessionHasErrors();

        $this->assertSame($original, FlowModel::findOrFail($flow->id)->config);
    }

    public function test_update_returns_spanish_graph_error_for_missing_edge_target(): void
    {
        $flow = FlowModelFactory::new()->create([
            'tenant_id' => $this->user->tenant_id,
            'version' => 1,
        ]);

        $config = [
            'start_step' => 's1',
            'steps' => [
                's1' => ['id' => 's1', 'type' => 'say', 'config' => ['text' => 'Hi'], 'next' => 'missing'],
                'hangup' => ['id' => 'hangup', 'type' => 'hangup', 'config' => []],
            ],
        ];

        $this->actingAs($this->user)
            ->withSession(['locale' => 'es'])
            ->from("/flows/{$flow->id}")
            ->patch("/flows/{$flow->id}", [
                'name' => $flow->name,
                'description' => $flow->description,
                'language' => $flow->language,
                'is_active' => true,
                'config' => json_encode($config),
            ])
            ->assertSessionHasErrors([
                'config' => trans('ui.graph_error_successor_missing', ['target' => 'missing'], 'es'),
            ]);
    }

    public function test_builder_shares_tenant_agents_for_voice_agent_steps(): void
    {
        $flow = FlowModelFactory::new()->create([
            'tenant_id' => $this->user->tenant_id,
        ]);
        $agent = ElevenLabsAgentModelFactory::new()->create([
            'tenant_id' => $this->user->tenant_id,
            'name' => 'Front desk',
            'elevenlabs_agent_id' => 'agent_front_desk',
        ]);
        ElevenLabsAgentModelFactory::new()->create([
            'name' => 'Other tenant agent',
            'elevenlabs_agent_id' => 'agent_other',
        ]);

        $this->actingAs($this->user)
            ->get("/flows/{$flow->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Flows/Builder')
                ->has('agents', 1)
                ->where('agents.0.id', $agent->elevenlabs_agent_id)
                ->where('agents.0.name', 'Front desk')
            );
    }
}
