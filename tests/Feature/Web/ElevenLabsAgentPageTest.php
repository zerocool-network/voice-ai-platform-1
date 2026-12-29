<?php

namespace Tests\Feature\Web;

use App\Infrastructure\Persistence\Eloquent\ElevenLabs\ElevenLabsAgentModel;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use App\Models\User;
use Database\Factories\TenantFactory;
use Database\Seeders\LanguageLinesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ElevenLabsAgentPageTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $tenant = TenantFactory::new()->create();
        $this->user = User::factory()->create(['tenant_id' => $tenant->id]);
        $this->user->givePermissionTo('agents.manage');
    }

    public function test_index_requires_authentication(): void
    {
        $this->get('/settings/agents')->assertRedirect('/login');
    }

    public function test_index_renders(): void
    {
        $this->actingAs($this->user)->get('/settings/agents')->assertOk();
    }

    public function test_index_shows_empty_state(): void
    {
        $response = $this->actingAs($this->user)->get('/settings/agents');

        $response->assertOk();
    }

    public function test_index_lists_agents(): void
    {
        ElevenLabsAgentModel::create([
            'tenant_id' => $this->user->tenant_id,
            'name' => 'Test Agent',
            'elevenlabs_agent_id' => 'abc123',
        ]);

        ElevenLabsAgentModel::create([
            'tenant_id' => $this->user->tenant_id,
            'name' => 'Support Agent',
            'elevenlabs_agent_id' => 'def456',
        ]);

        $response = $this->actingAs($this->user)->get('/settings/agents');

        $response->assertOk();
        $response->assertSee('Test Agent');
        $response->assertSee('Support Agent');
        $response->assertSee('abc123');
        $response->assertSee('def456');
        $response->assertInertia(fn ($page) => $page
            ->component('Settings/Agents/Index')
            ->has('agents', 2)
        );
    }

    public function test_create_requires_api_key(): void
    {
        $this->actingAs($this->user)
            ->post('/settings/agents', ['name' => 'My Agent'])
            ->assertRedirect('/settings/agents');

        $this->assertEquals(0, ElevenLabsAgentModel::count());
    }

    public function test_create_calls_elevenlabs_api(): void
    {
        $tenant = TenantModel::find($this->user->tenant_id);
        $tenant->update(['settings' => array_merge($tenant->settings ?? [], [
            'elevenlabs_api_key' => Crypt::encryptString('test-key-123'),
        ])]);

        Http::fake([
            'api.elevenlabs.io/v1/convai/agents/create' => Http::response([
                'agent_id' => 'agent_987',
            ], 200),
        ]);

        $this->actingAs($this->user)
            ->post('/settings/agents', [
                'name' => 'My Agent',
                'system_prompt' => 'You are helpful.',
            ])
            ->assertRedirect('/settings/agents');

        $agent = ElevenLabsAgentModel::where('tenant_id', $this->user->tenant_id)->first();
        $this->assertNotNull($agent);
        $this->assertEquals('My Agent', $agent->name);
        $this->assertEquals('agent_987', $agent->elevenlabs_agent_id);
    }

    public function test_agent_requests_send_the_decrypted_api_key(): void
    {
        $tenant = TenantModel::find($this->user->tenant_id);
        $tenant->setElevenLabsApiKey('test-key-123');
        $tenant->save();
        $agent = ElevenLabsAgentModel::create([
            'tenant_id' => $tenant->id,
            'name' => 'Agent',
            'elevenlabs_agent_id' => 'agent_123',
            'config' => [],
        ]);

        Http::fake(['api.elevenlabs.io/*' => Http::response([
            'agent_id' => 'agent_new',
            'agents' => [],
            'documents' => [],
            'signed_url' => 'wss://example.test',
        ])]);

        $this->actingAs($this->user);
        $this->post('/settings/agents', ['name' => 'New'])->assertRedirect();
        $this->patch("/settings/agents/{$agent->id}", ['name' => 'Renamed'])->assertRedirect();
        $this->post(route('settings.agents.sync'))->assertRedirect();
        $this->postJson(route('settings.agents.signed-url', $agent->id))->assertOk();
        $this->delete("/settings/agents/{$agent->id}")->assertRedirect();

        $this->assertCount(5, Http::recorded());
        foreach (Http::recorded() as [$sent]) {
            $this->assertSame(['test-key-123'], $sent->header('xi-api-key'), $sent->method().' '.$sent->url());
        }
    }

    public function test_update_agent(): void
    {
        $agent = ElevenLabsAgentModel::create([
            'tenant_id' => $this->user->tenant_id,
            'name' => 'Old Name',
            'elevenlabs_agent_id' => 'agent_123',
            'config' => ['system_prompt' => 'Old prompt'],
        ]);

        $tenant = TenantModel::find($this->user->tenant_id);
        $tenant->update(['settings' => array_merge($tenant->settings ?? [], [
            'elevenlabs_api_key' => Crypt::encryptString('test-key-123'),
        ])]);

        Http::fake([
            'api.elevenlabs.io/v1/convai/agents/agent_123' => Http::response([
                'agent_id' => 'agent_123',
            ], 200),
        ]);

        $this->actingAs($this->user)
            ->patch("/settings/agents/{$agent->id}", [
                'name' => 'Updated Agent',
                'system_prompt' => 'New prompt',
            ])
            ->assertRedirect('/settings/agents');

        $agent->refresh();
        $this->assertEquals('Updated Agent', $agent->name);
    }

    public function test_delete_agent(): void
    {
        $agent = ElevenLabsAgentModel::create([
            'tenant_id' => $this->user->tenant_id,
            'name' => 'To Delete',
            'elevenlabs_agent_id' => 'agent_456',
        ]);

        Http::fake([
            'api.elevenlabs.io/v1/convai/agents/agent_456' => Http::response(null, 200),
        ]);

        $this->actingAs($this->user)
            ->delete("/settings/agents/{$agent->id}")
            ->assertRedirect('/settings/agents');

        $this->assertNull($agent->fresh());
    }

    public function test_sync_imports_remote_agents(): void
    {
        $tenant = TenantModel::find($this->user->tenant_id);
        $tenant->update(['settings' => array_merge($tenant->settings ?? [], [
            'elevenlabs_api_key' => Crypt::encryptString('test-key-123'),
        ])]);

        Http::fake([
            'api.elevenlabs.io/v1/convai/agents' => Http::response([
                'agents' => [
                    ['agent_id' => 'remote_1', 'name' => 'Remote Agent 1'],
                    ['agent_id' => 'remote_2', 'name' => 'Remote Agent 2'],
                ],
            ], 200),
        ]);

        $this->actingAs($this->user)
            ->post('/settings/agents/sync')
            ->assertRedirect('/settings/agents');

        $agents = ElevenLabsAgentModel::where('tenant_id', $this->user->tenant_id)->get();
        $this->assertCount(2, $agents);
        $this->assertEquals('Remote Agent 1', $agents[0]->name);
        $this->assertEquals('remote_2', $agents[1]->elevenlabs_agent_id);
    }

    public function test_sync_does_not_duplicate_existing_agents(): void
    {
        ElevenLabsAgentModel::create([
            'tenant_id' => $this->user->tenant_id,
            'name' => 'Existing Agent',
            'elevenlabs_agent_id' => 'remote_1',
        ]);

        $tenant = TenantModel::find($this->user->tenant_id);
        $tenant->update(['settings' => array_merge($tenant->settings ?? [], [
            'elevenlabs_api_key' => Crypt::encryptString('test-key-123'),
        ])]);

        Http::fake([
            'api.elevenlabs.io/v1/convai/agents' => Http::response([
                'agents' => [
                    ['agent_id' => 'remote_1', 'name' => 'Existing Agent'],
                    ['agent_id' => 'remote_2', 'name' => 'New Agent'],
                ],
            ], 200),
        ]);

        $this->actingAs($this->user)->post('/settings/agents/sync');

        $agents = ElevenLabsAgentModel::where('tenant_id', $this->user->tenant_id)->get();
        $this->assertCount(2, $agents);
    }

    public function test_sync_requires_api_key(): void
    {
        $this->actingAs($this->user)
            ->post('/settings/agents/sync')
            ->assertRedirect('/settings/agents');
    }

    public function test_create_sends_tools_built_in_tools_and_guardrails_to_elevenlabs(): void
    {
        $tenant = TenantModel::find($this->user->tenant_id);
        $tenant->update(['settings' => array_merge($tenant->settings ?? [], [
            'elevenlabs_api_key' => Crypt::encryptString('test-key-123'),
        ])]);

        Http::fake([
            'api.elevenlabs.io/v1/convai/agents/create' => Http::response(['agent_id' => 'agent_987'], 200),
        ]);

        $this->actingAs($this->user)
            ->post('/settings/agents', [
                'name' => 'My Agent',
                'system_prompt' => 'You are helpful.',
                'tools' => [
                    [
                        'name' => 'get_weather',
                        'description' => 'Get the weather',
                        'method' => 'POST',
                        'url' => 'https://api.example.com/weather',
                        'params' => [
                            ['name' => 'location', 'type' => 'string', 'description' => 'City', 'required' => true],
                        ],
                    ],
                ],
                'built_in_tools' => [
                    'end_call' => true,
                    'transfer_to_number' => true,
                    'transfer_number' => '+34600000000',
                ],
                'guardrails' => [
                    'focus' => true,
                    'content' => [
                        'harassment' => ['enabled' => true, 'threshold' => 0.5],
                    ],
                ],
            ])
            ->assertRedirect('/settings/agents');

        Http::assertSent(function ($request) {
            if ($request->url() !== 'https://api.elevenlabs.io/v1/convai/agents/create') {
                return true;
            }

            $prompt = $request->data()['conversation_config']['agent']['prompt'];
            $this->assertSame('get_weather', $prompt['tools'][0]['name']);
            $this->assertSame('webhook', $prompt['tools'][0]['type']);
            $this->assertSame(['location'], $prompt['tools'][0]['api_schema']['request_body_schema']['required']);
            $this->assertArrayHasKey('end_call', $prompt['built_in_tools']);
            $this->assertSame('+34600000000', $prompt['built_in_tools']['transfer_to_number']['transfers'][0]['transfer_destination']['phone_number']);

            $guardrails = $request->data()['platform_settings']['guardrails'];
            $this->assertTrue($guardrails['focus']['is_enabled']);
            $this->assertSame(0.5, $guardrails['content']['config']['harassment']['threshold']);

            return true;
        });
    }

    public function test_signed_url_returns_url_for_existing_agent(): void
    {
        $agent = ElevenLabsAgentModel::create([
            'tenant_id' => $this->user->tenant_id,
            'name' => 'My Agent',
            'elevenlabs_agent_id' => 'agent_123',
        ]);

        $tenant = TenantModel::find($this->user->tenant_id);
        $tenant->update(['settings' => array_merge($tenant->settings ?? [], [
            'elevenlabs_api_key' => Crypt::encryptString('test-key-123'),
        ])]);

        Http::fake([
            'api.elevenlabs.io/v1/convai/conversation/get-signed-url*' => Http::response([
                'signed_url' => 'wss://api.elevenlabs.io/v1/convai/conversation?signature=abc',
            ], 200),
        ]);

        $this->actingAs($this->user)
            ->postJson("/settings/agents/{$agent->id}/signed-url")
            ->assertOk()
            ->assertJson(['signed_url' => 'wss://api.elevenlabs.io/v1/convai/conversation?signature=abc']);
    }

    public function test_signed_url_requires_api_key(): void
    {
        $agent = ElevenLabsAgentModel::create([
            'tenant_id' => $this->user->tenant_id,
            'name' => 'My Agent',
            'elevenlabs_agent_id' => 'agent_123',
        ]);

        $this->actingAs($this->user)
            ->postJson("/settings/agents/{$agent->id}/signed-url")
            ->assertStatus(422);
    }

    public function test_sync_handles_api_error(): void
    {
        $tenant = TenantModel::find($this->user->tenant_id);
        $tenant->update(['settings' => array_merge($tenant->settings ?? [], [
            'elevenlabs_api_key' => Crypt::encryptString('test-key-123'),
        ])]);

        Http::fake([
            'api.elevenlabs.io/v1/convai/agents' => Http::response(null, 500),
        ]);

        $this->actingAs($this->user)
            ->post('/settings/agents/sync')
            ->assertRedirect('/settings/agents');
    }

    public function test_create_sends_knowledge_base_and_rag_to_elevenlabs(): void
    {
        $tenant = TenantModel::find($this->user->tenant_id);
        $tenant->update(['settings' => array_merge($tenant->settings ?? [], [
            'elevenlabs_api_key' => Crypt::encryptString('test-key-123'),
        ])]);

        Http::fake([
            'api.elevenlabs.io/v1/convai/agents/create' => Http::response(['agent_id' => 'agent_987'], 200),
        ]);

        $this->actingAs($this->user)
            ->post('/settings/agents', [
                'name' => 'My Agent',
                'system_prompt' => 'You are helpful.',
                'knowledge_base' => [
                    ['id' => 'doc_1', 'name' => 'Product Guide', 'type' => 'file'],
                ],
                'rag_enabled' => true,
            ])
            ->assertRedirect('/settings/agents');

        Http::assertSent(function ($request) {
            if ($request->url() !== 'https://api.elevenlabs.io/v1/convai/agents/create') {
                return true;
            }

            $prompt = $request->data()['conversation_config']['agent']['prompt'];
            $this->assertSame('doc_1', $prompt['knowledge_base'][0]['id']);
            $this->assertSame('file', $prompt['knowledge_base'][0]['type']);
            $this->assertSame('auto', $prompt['knowledge_base'][0]['usage_mode']);
            $this->assertTrue($prompt['rag']['enabled']);

            return true;
        });
    }

    public function test_knowledge_base_index_lists_documents(): void
    {
        $tenant = TenantModel::find($this->user->tenant_id);
        $tenant->update(['settings' => array_merge($tenant->settings ?? [], [
            'elevenlabs_api_key' => Crypt::encryptString('test-key-123'),
        ])]);

        Http::fake([
            'api.elevenlabs.io/v1/convai/knowledge-base*' => Http::response([
                'documents' => [
                    ['id' => 'doc_1', 'name' => 'Product Guide', 'type' => 'file'],
                ],
            ], 200),
        ]);

        $this->actingAs($this->user)
            ->getJson('/settings/agents/knowledge-base')
            ->assertOk()
            ->assertJsonPath('documents.0.id', 'doc_1');
    }

    public function test_knowledge_base_index_requires_api_key(): void
    {
        $this->actingAs($this->user)
            ->getJson('/settings/agents/knowledge-base')
            ->assertStatus(422);
    }

    public function test_knowledge_base_index_returns_spanish_missing_key_message(): void
    {
        (new LanguageLinesSeeder)->run();

        $this->actingAs($this->user)
            ->withSession(['locale' => 'es'])
            ->getJson('/settings/agents/knowledge-base')
            ->assertStatus(422)
            ->assertJsonPath('message', trans('ui.flash_configure_elevenlabs', [], 'es'));
    }

    public function test_knowledge_base_store_url_creates_document(): void
    {
        $tenant = TenantModel::find($this->user->tenant_id);
        $tenant->update(['settings' => array_merge($tenant->settings ?? [], [
            'elevenlabs_api_key' => Crypt::encryptString('test-key-123'),
        ])]);

        Http::fake([
            'api.elevenlabs.io/v1/convai/knowledge-base/url' => Http::response([
                'id' => 'doc_2', 'name' => 'https://example.com/docs',
            ], 200),
        ]);

        $this->actingAs($this->user)
            ->postJson('/settings/agents/knowledge-base/url', ['url' => 'https://example.com/docs'])
            ->assertOk()
            ->assertJson(['id' => 'doc_2']);
    }

    public function test_knowledge_base_store_text_creates_document(): void
    {
        $tenant = TenantModel::find($this->user->tenant_id);
        $tenant->update(['settings' => array_merge($tenant->settings ?? [], [
            'elevenlabs_api_key' => Crypt::encryptString('test-key-123'),
        ])]);

        Http::fake([
            'api.elevenlabs.io/v1/convai/knowledge-base/text' => Http::response([
                'id' => 'doc_3', 'name' => 'Pasted text',
            ], 200),
        ]);

        $this->actingAs($this->user)
            ->postJson('/settings/agents/knowledge-base/text', ['text' => 'Some knowledge base content.'])
            ->assertOk()
            ->assertJson(['id' => 'doc_3']);
    }

    public function test_knowledge_base_store_file_uploads_document(): void
    {
        $tenant = TenantModel::find($this->user->tenant_id);
        $tenant->update(['settings' => array_merge($tenant->settings ?? [], [
            'elevenlabs_api_key' => Crypt::encryptString('test-key-123'),
        ])]);

        Http::fake([
            'api.elevenlabs.io/v1/convai/knowledge-base/file' => Http::response([
                'id' => 'doc_4', 'name' => 'guide.pdf',
            ], 200),
        ]);

        $this->actingAs($this->user)
            ->post('/settings/agents/knowledge-base/file', [
                'file' => UploadedFile::fake()->create('guide.pdf', 100),
            ])
            ->assertOk()
            ->assertJson(['id' => 'doc_4']);
    }
}
