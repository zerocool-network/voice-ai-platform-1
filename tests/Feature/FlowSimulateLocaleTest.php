<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Factories\FlowModelFactory;
use Database\Factories\TenantFactory;
use Database\Seeders\LanguageLinesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlowSimulateLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_simulate_returns_translation_keys_for_system_messages(): void
    {
        (new LanguageLinesSeeder)->run();

        $tenant = TenantFactory::new()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        $user->givePermissionTo('flows.manage');

        $flow = FlowModelFactory::new()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Knowledge Loop',
            'config' => [
                'start_step' => 'welcome',
                'steps' => [
                    'welcome' => [
                        'id' => 'welcome',
                        'type' => 'say',
                        'config' => ['text' => 'Hello'],
                        'next' => 'search',
                    ],
                    'search' => [
                        'id' => 'search',
                        'type' => 'knowledge',
                        'config' => ['query' => '{{query}}'],
                        'next' => 'welcome',
                    ],
                ],
            ],
        ]);

        $this->actingAs($user)
            ->withSession(['locale' => 'es'])
            ->get("/flows/{$flow->id}/simulate")
            ->assertOk()
            ->assertJsonPath('results.0.output', 'Hello')
            ->assertJsonPath('results.1.output_key', 'ui.simulation_knowledge')
            ->assertJsonPath('results.1.output_params.query', '{{query}}')
            ->assertJsonPath('results.20.output_key', 'ui.simulation_max_steps');
    }
}
