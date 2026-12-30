<?php

namespace Tests\Feature\Integrations;

use App\Enums\HubSpotConsoleModule;
use App\Enums\HubSpotObjectType;
use App\Enums\IntegrationProvider;
use App\Enums\IntegrationStatus;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use App\Models\User;
use App\Services\Integrations\IntegrationConnectionService;
use Database\Factories\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HubSpotConsoleTest extends TestCase
{
    use RefreshDatabase;

    private TenantModel $tenant;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config([
            'hubspot.client_id' => 'hs-client',
            'hubspot.client_secret' => 'hs-secret',
            'hubspot.redirect_uri' => 'https://app.test/settings/integrations/hubspot/callback',
            'hubspot.api_base' => 'https://api.hubapi.com',
        ]);
        $this->tenant = TenantFactory::new()->create();
        $this->user = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role' => 'owner',
        ]);
    }

    public function test_overview_renders_console_shell(): void
    {
        $this->actingAs($this->user)
            ->get(route('settings.integrations.hubspot'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Integrations/HubSpot/Overview')
                ->has('nav')
                ->has('object_types')
                ->has('scopes.required')
                ->has('nav_stats')
            );
    }

    public function test_nav_stats_granted_count_never_exceeds_required_count(): void
    {
        $knownScopeCount = count(array_unique([
            ...config('hubspot.scopes'),
            ...config('hubspot.optional_scopes'),
        ]));

        $this->connectHubSpot(scopes: [
            ...config('hubspot.scopes'),
            ...config('hubspot.optional_scopes'),
        ]);

        $this->actingAs($this->user)
            ->get(route('settings.integrations.hubspot'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('nav_stats.required_count', $knownScopeCount)
                ->where('nav_stats.granted_count', $knownScopeCount)
            );
    }

    public function test_nav_hides_modules_without_granted_scopes(): void
    {
        $this->connectHubSpot(scopes: [
            'oauth',
            'crm.objects.contacts.read',
            'crm.objects.contacts.write',
            'crm.objects.companies.read',
            'crm.objects.deals.read',
            'crm.objects.owners.read',
            'crm.schemas.contacts.read',
            'tickets',
            'timeline',
        ]);

        Http::fake([
            'api.hubapi.com/account-info/v3/details' => Http::response([
                'portalId' => 12345,
                'timeZone' => 'UTC',
            ]),
        ]);

        $this->actingAs($this->user)
            ->get(route('settings.integrations.hubspot'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Integrations/HubSpot/Overview')
                ->where('nav_stats.locked', fn ($locked) => is_int($locked) && $locked > 0)
                ->where('nav', function ($nav) {
                    $keys = collect($nav)->flatMap(fn ($g) => collect($g['items'])->pluck('key'))->all();

                    return in_array('object:contacts', $keys, true)
                        && in_array('owners', $keys, true)
                        && in_array('pipelines', $keys, true)
                        && ! in_array('lists', $keys, true)
                        && ! in_array('forms', $keys, true)
                        && ! in_array('settings-users', $keys, true)
                        && ! in_array('files', $keys, true);
                })
                ->where('object_types', function ($types) {
                    $slugs = collect($types)->pluck('slug')->all();

                    return in_array('contacts', $slugs, true)
                        && ! in_array('products', $slugs, true);
                })
            );
    }

    public function test_nav_includes_settings_users_when_scope_granted(): void
    {
        $this->connectHubSpot(scopes: [
            'oauth',
            'crm.objects.contacts.read',
            'settings.users.read',
        ]);

        Http::fake([
            'api.hubapi.com/account-info/v3/details' => Http::response([
                'portalId' => 12345,
            ]),
        ]);

        $this->actingAs($this->user)
            ->get(route('settings.integrations.hubspot'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('nav', function ($nav) {
                    $keys = collect($nav)->flatMap(fn ($g) => collect($g['items'])->pluck('key'))->all();

                    return in_array('settings-users', $keys, true);
                })
            );
    }

    public function test_marketing_group_hidden_with_crm_core_scopes_only(): void
    {
        $this->connectHubSpot(scopes: [
            'oauth',
            'timeline',
            'tickets',
            'crm.objects.contacts.read',
            'crm.objects.contacts.write',
            'crm.objects.companies.read',
            'crm.objects.companies.write',
            'crm.objects.deals.read',
            'crm.objects.deals.write',
            'crm.schemas.contacts.read',
            'crm.schemas.companies.read',
            'crm.schemas.deals.read',
            'crm.objects.owners.read',
        ]);

        Http::fake([
            'api.hubapi.com/account-info/v3/details' => Http::response(['portalId' => 12345]),
        ]);

        $this->actingAs($this->user)
            ->get(route('settings.integrations.hubspot'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('nav', function ($nav) {
                    $groups = collect($nav)->pluck('group')->all();
                    $keys = collect($nav)->flatMap(fn ($g) => collect($g['items'])->pluck('key'))->all();

                    return ! in_array('marketing', $groups, true)
                        && ! in_array('forms', $keys, true)
                        && ! in_array('marketing-emails', $keys, true)
                        && ! in_array('marketing-events', $keys, true)
                        && ! in_array('transactional', $keys, true)
                        && ! in_array('campaigns', $keys, true)
                        && ! in_array('comms-prefs', $keys, true);
                })
            );

        $this->assertSame(
            ['crm.objects.marketing_events.read'],
            HubSpotConsoleModule::MarketingEvents->requiredScopes()
        );
        $this->assertSame(
            ['transactional-email'],
            HubSpotConsoleModule::Transactional->requiredScopes()
        );
    }

    public function test_marketing_nav_appears_when_marketing_scopes_granted(): void
    {
        $this->connectHubSpot(scopes: [
            'oauth',
            'forms',
            'content',
            'crm.objects.marketing_events.read',
            'transactional-email',
            'marketing.campaigns.read',
            'communication_preferences.read',
        ]);

        Http::fake([
            'api.hubapi.com/account-info/v3/details' => Http::response(['portalId' => 12345]),
        ]);

        $this->actingAs($this->user)
            ->get(route('settings.integrations.hubspot'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('nav', function ($nav) {
                    $keys = collect($nav)->flatMap(fn ($g) => collect($g['items'])->pluck('key'))->all();

                    return in_array('forms', $keys, true)
                        && in_array('marketing-emails', $keys, true)
                        && in_array('marketing-events', $keys, true)
                        && in_array('transactional', $keys, true)
                        && in_array('campaigns', $keys, true)
                        && in_array('comms-prefs', $keys, true);
                })
            );
    }

    public function test_contacts_index_soft_fails_when_disconnected(): void
    {
        $this->actingAs($this->user)
            ->get(route('settings.integrations.hubspot.objects.index', 'contacts'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Integrations/HubSpot/Crm/ObjectIndex')
                ->where('object_type.slug', 'contacts')
            );
    }

    public function test_contacts_index_loads_records_when_connected(): void
    {
        $this->connectHubSpot();

        Http::fake([
            'api.hubapi.com/crm/v3/objects/contacts*' => Http::response([
                'results' => [
                    ['id' => '1', 'properties' => ['firstname' => 'Ada', 'lastname' => 'Lovelace', 'email' => 'ada@example.com']],
                ],
                'paging' => null,
            ]),
            'api.hubapi.com/crm/v3/properties/contacts*' => Http::response([
                'results' => [
                    ['name' => 'email', 'label' => 'Email', 'type' => 'string'],
                ],
            ]),
        ]);

        $this->actingAs($this->user)
            ->get(route('settings.integrations.hubspot.objects.index', 'contacts'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Integrations/HubSpot/Crm/ObjectIndex')
                ->where('api_meta.ok', true)
                ->has('records.results', 1)
            );
    }

    public function test_create_contact_requires_manage_and_validates(): void
    {
        $this->connectHubSpot();

        $this->actingAs($this->user)
            ->post(route('settings.integrations.hubspot.objects.store', 'contacts'), [])
            ->assertSessionHasErrors('properties');
    }

    public function test_create_contact_posts_to_hubspot(): void
    {
        $this->connectHubSpot();

        Http::fake([
            'api.hubapi.com/crm/v3/objects/contacts' => Http::response([
                'id' => '99',
                'properties' => ['email' => 'new@example.com'],
            ], 201),
        ]);

        $this->actingAs($this->user)
            ->post(route('settings.integrations.hubspot.objects.store', 'contacts'), [
                'properties' => ['email' => 'new@example.com', 'firstname' => 'New'],
            ])
            ->assertRedirect(route('settings.integrations.hubspot.objects.show', ['contacts', '99']));
    }

    public function test_module_page_conversations_renders(): void
    {
        $this->connectHubSpot();

        Http::fake([
            'api.hubapi.com/conversations/v3/conversations/threads*' => Http::response([
                'results' => [['id' => 'thread-1', 'status' => 'OPEN']],
            ]),
        ]);

        $this->actingAs($this->user)
            ->get(route('settings.integrations.hubspot.modules.show', 'conversations'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Integrations/HubSpot/ModulePage')
                ->where('module.key', 'conversations')
            );
    }

    public function test_files_module_uses_search_endpoint(): void
    {
        $this->connectHubSpot();

        Http::fake([
            'api.hubapi.com/files/v3/files/search*' => Http::response([
                'results' => [
                    ['id' => 'file-1', 'name' => 'logo.png'],
                ],
            ]),
        ]);

        $this->actingAs($this->user)
            ->get(route('settings.integrations.hubspot.modules.show', 'files'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Integrations/HubSpot/ModulePage')
                ->where('module.key', 'files')
                ->where('api_meta.ok', true)
                ->has('payload.results', 1)
            );

        Http::assertSent(function ($request) {
            return $request->method() === 'GET'
                && str_contains($request->url(), '/files/v3/files/search');
        });

        Http::assertNotSent(function ($request) {
            return $request->method() === 'GET'
                && preg_match('#/files/v3/files/?(\?|$)#', $request->url()) === 1;
        });
    }

    public function test_transactional_module_lists_smtp_tokens_not_send_endpoint(): void
    {
        $this->connectHubSpot();

        Http::fake([
            'api.hubapi.com/marketing/v3/transactional/smtp-tokens*' => Http::response([
                'results' => [
                    ['id' => 'tok-1', 'campaignName' => 'receipts'],
                ],
            ]),
        ]);

        $this->actingAs($this->user)
            ->get(route('settings.integrations.hubspot.modules.show', 'transactional'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Integrations/HubSpot/ModulePage')
                ->where('module.key', 'transactional')
                ->where('api_meta.ok', true)
                ->has('payload.results', 1)
            );

        Http::assertSent(function ($request) {
            return $request->method() === 'GET'
                && str_contains($request->url(), '/marketing/v3/transactional/smtp-tokens');
        });

        Http::assertNotSent(function ($request) {
            return $request->method() === 'GET'
                && str_contains($request->url(), '/marketing/v3/transactional/single-email/send');
        });
    }

    public function test_timeline_module_does_not_get_write_only_events_path(): void
    {
        $this->connectHubSpot();

        Http::fake();

        $this->actingAs($this->user)
            ->get(route('settings.integrations.hubspot.modules.show', 'timeline'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Integrations/HubSpot/ModulePage')
                ->where('module.key', 'timeline')
                ->where('api_meta.ok', true)
                ->where('payload.hint', fn ($hint) => is_string($hint) && str_contains($hint, 'write-only'))
            );

        Http::assertNothingSent();
    }

    public function test_exports_module_soft_payload_without_list_get(): void
    {
        $this->connectHubSpot();

        Http::fake();

        $this->actingAs($this->user)
            ->get(route('settings.integrations.hubspot.modules.show', 'exports'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Integrations/HubSpot/ModulePage')
                ->where('module.key', 'exports')
                ->where('api_meta.ok', true)
                ->where('payload.start_path', 'POST /crm/v3/exports/export/async')
            );

        Http::assertNothingSent();
    }

    public function test_module_missing_scope_surfaces_api_meta(): void
    {
        $this->connectHubSpot();

        Http::fake([
            'api.hubapi.com/marketing/v3/transactional/smtp-tokens*' => Http::response([
                'message' => 'This app hasn\'t been granted all required scopes to make this call.',
            ], 403),
        ]);

        $this->actingAs($this->user)
            ->get(route('settings.integrations.hubspot.modules.show', 'transactional'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Integrations/HubSpot/ModulePage')
                ->where('api_meta.ok', false)
                ->where('api_meta.missing_scope', true)
            );
    }

    public function test_api_401_marks_integration_error(): void
    {
        $this->connectHubSpot();

        Http::fake([
            'api.hubapi.com/files/v3/files/search*' => Http::response([
                'message' => 'Authentication credentials not found.',
            ], 401),
        ]);

        $this->actingAs($this->user)
            ->get(route('settings.integrations.hubspot.modules.show', 'files'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('api_meta.ok', false)
            );

        $this->tenant->refresh();
        $this->assertSame(
            IntegrationStatus::Error->value,
            $this->tenant->settings['integrations']['hubspot']['status']
        );
    }

    public function test_voice_sync_page_renders(): void
    {
        $this->actingAs($this->user)
            ->get(route('settings.integrations.hubspot.voice-sync'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Integrations/HubSpot/Voice/SyncWizard')
            );
    }

    public function test_voice_sync_only_stores_the_options_that_are_used(): void
    {
        $this->actingAs($this->user)
            ->post(route('settings.integrations.hubspot.voice-sync.update'), [
                'create_contact' => true,
                'log_call_engagement' => false,
                'create_ticket_on_transfer' => true,
                'create_company' => true,
                'property_map' => ['from_number' => 'phone'],
                'target_objects' => ['companies'],
            ])
            ->assertRedirect();

        $sync = $this->tenant->fresh()->settings['integrations']['hubspot']['sync'];

        $this->assertSame([
            'create_contact' => true,
            'log_call_engagement' => false,
            'create_ticket_on_transfer' => true,
        ], $sync);
    }

    public function test_voice_sync_wizard_only_offers_the_options_that_run(): void
    {
        $wizard = (string) file_get_contents(resource_path('js/Pages/Settings/Integrations/HubSpot/Voice/SyncWizard.jsx'));

        foreach (['create_contact', 'log_call_engagement', 'create_ticket_on_transfer'] as $kept) {
            $this->assertStringContainsString("'{$kept}'", $wizard);
        }
        foreach (['create_company', 'create_lead', 'create_deal', 'log_task', 'send_timeline_event', 'send_app_event', 'property_map', 'target_objects'] as $removed) {
            $this->assertStringNotContainsString($removed, $wizard);
        }
    }

    public function test_agent_cannot_mutate_hubspot(): void
    {
        $agent = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role' => 'agent',
        ]);
        $this->connectHubSpot();

        $this->actingAs($agent)
            ->post(route('settings.integrations.hubspot.objects.store', 'contacts'), [
                'properties' => ['email' => 'x@example.com'],
            ])
            ->assertForbidden();
    }

    public function test_unknown_object_type_returns_404(): void
    {
        $this->actingAs($this->user)
            ->get(route('settings.integrations.hubspot.objects.index', 'not-a-real-type'))
            ->assertNotFound();
    }

    public function test_all_object_types_are_registered(): void
    {
        $this->assertGreaterThanOrEqual(30, count(HubSpotObjectType::cases()));
    }

    public function test_oauth_scopes_include_settings_users(): void
    {
        $scopes = config('hubspot.scopes');

        $this->assertContains('settings.users.read', $scopes);
        $this->assertContains('settings.users.write', $scopes);
        $this->assertNotContains('crm.objects.users.read', $scopes);
        $this->assertNull(HubSpotObjectType::tryFromSlug('users'));
    }

    public function test_users_object_redirects_to_settings_users_module(): void
    {
        $this->actingAs($this->user)
            ->get(route('settings.integrations.hubspot.objects.index', 'users'))
            ->assertRedirect(route('settings.integrations.hubspot.modules.show', 'settings-users'));
    }

    public function test_webhook_persists_event_rows(): void
    {
        config(['hubspot.client_secret' => 'test-secret']);
        $this->connectHubSpot('12345');

        $body = json_encode([[
            'portalId' => 12345,
            'subscriptionType' => 'contact.creation',
            'objectId' => 77,
        ]], JSON_THROW_ON_ERROR);

        $signature = hash('sha256', 'test-secret'.$body);

        $this->call(
            'POST',
            route('webhooks.hubspot'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_HUBSPOT_SIGNATURE' => $signature,
                'HTTP_X_HUBSPOT_SIGNATURE_VERSION' => 'v1',
            ],
            $body
        )->assertOk();

        $this->assertDatabaseHas('hubspot_webhook_events', [
            'tenant_id' => $this->tenant->id,
            'portal_id' => '12345',
            'object_id' => '77',
        ]);
    }

    /**
     * @param  list<string>|null  $scopes
     */
    private function connectHubSpot(string $portalId = '12345', ?array $scopes = null): void
    {
        app(IntegrationConnectionService::class)->put($this->tenant, IntegrationProvider::HubSpot, [
            'status' => IntegrationStatus::Connected->value,
            'portal_id' => $portalId,
            'scopes' => $scopes ?? config('hubspot.scopes'),
            'auth_source' => 'oauth',
            'oauth' => [
                'access_token' => 'hs-access',
                'refresh_token' => 'hs-refresh',
                'expires_at' => now()->addHour()->timestamp,
            ],
            'sync' => [
                'create_contact' => true,
                'log_call_engagement' => true,
                'create_ticket_on_transfer' => false,
            ],
        ]);
    }
}
