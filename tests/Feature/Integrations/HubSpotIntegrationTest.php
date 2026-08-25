<?php

namespace Tests\Feature\Integrations;

use App\Enums\IntegrationProvider;
use App\Enums\IntegrationStatus;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use App\Models\User;
use App\Services\Integrations\HubSpot\HubSpotOAuthService;
use App\Services\Integrations\IntegrationConnectionService;
use Database\Factories\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HubSpotIntegrationTest extends TestCase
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
        ]);
        $this->tenant = TenantFactory::new()->create();
        $this->user = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role' => 'owner',
        ]);
    }

    public function test_callback_stores_oauth_tokens(): void
    {
        Http::fake([
            'api.hubapi.com/oauth/v1/token' => Http::response([
                'access_token' => 'hs-access',
                'refresh_token' => 'hs-refresh',
                'expires_in' => 21600,
                'scope' => 'crm.objects.contacts.read crm.objects.contacts.write',
            ]),
            'api.hubapi.com/account-info/v3/details' => Http::response([
                'portalId' => 12345,
            ]),
        ]);

        $state = Crypt::encryptString(json_encode([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'created_at' => now()->timestamp,
        ]));

        $this->actingAs($this->user)
            ->get(route('settings.integrations.hubspot.callback', [
                'code' => 'auth-code',
                'state' => $state,
            ]))
            ->assertRedirect(route('settings.integrations.hubspot'))
            ->assertSessionHas('success');

        $this->tenant->refresh();
        $hubspot = $this->tenant->settings['integrations']['hubspot'];
        $this->assertSame(IntegrationStatus::Connected->value, $hubspot['status']);
        $this->assertSame('12345', $hubspot['portal_id']);
        $this->assertSame('oauth', $hubspot['auth_source']);
        $this->assertSame(
            ['crm.objects.contacts.read', 'crm.objects.contacts.write'],
            $hubspot['scopes']
        );
        $this->assertNotEmpty($hubspot['oauth']['refresh_token'] ?? null);
    }

    public function test_callback_resolves_scopes_from_access_token_info_when_token_scope_empty(): void
    {
        Http::fake([
            'api.hubapi.com/oauth/v1/token' => Http::response([
                'access_token' => 'hs-access',
                'refresh_token' => 'hs-refresh',
                'expires_in' => 21600,
            ]),
            'api.hubapi.com/oauth/v1/access-tokens/hs-access' => Http::response([
                'scopes' => ['crm.objects.contacts.read', 'settings.users.read', 'oauth'],
                'hub_id' => 12345,
            ]),
            'api.hubapi.com/account-info/v3/details' => Http::response([
                'portalId' => 12345,
            ]),
        ]);

        $state = Crypt::encryptString(json_encode([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'created_at' => now()->timestamp,
        ]));

        $this->actingAs($this->user)
            ->get(route('settings.integrations.hubspot.callback', [
                'code' => 'auth-code',
                'state' => $state,
            ]))
            ->assertRedirect(route('settings.integrations.hubspot'))
            ->assertSessionHas('success');

        $this->tenant->refresh();
        $hubspot = $this->tenant->settings['integrations']['hubspot'];
        $this->assertSame(
            ['crm.objects.contacts.read', 'settings.users.read', 'oauth'],
            $hubspot['scopes']
        );
        $this->assertNotContains('', $hubspot['scopes']);
    }

    public function test_disconnect_clears_hubspot_settings(): void
    {
        app(IntegrationConnectionService::class)->put($this->tenant, IntegrationProvider::HubSpot, [
            'status' => IntegrationStatus::Connected->value,
            'portal_id' => '99',
            'oauth' => [
                'access_token' => 'a',
                'refresh_token' => 'r',
                'expires_at' => now()->addHour()->timestamp,
            ],
        ]);

        $this->actingAs($this->user)
            ->post(route('settings.integrations.hubspot.disconnect'))
            ->assertRedirect(route('settings.integrations.hubspot'));

        $this->tenant->refresh();
        $this->assertArrayNotHasKey('hubspot', $this->tenant->settings['integrations'] ?? []);
    }

    public function test_hubspot_page_renders(): void
    {
        $this->actingAs($this->user)
            ->get(route('settings.integrations.hubspot'))
            ->assertOk();
    }

    public function test_connect_uses_inertia_location_for_external_oauth(): void
    {
        $this->actingAs($this->user)
            ->withHeaders(['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest'])
            ->post(route('settings.integrations.hubspot.connect'))
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location');
    }

    public function test_authorize_url_includes_optional_scopes(): void
    {
        config([
            'hubspot.optional_scopes' => ['business-intelligence'],
        ]);

        $url = app(HubSpotOAuthService::class)
            ->authorizationUrl($this->tenant, $this->user->id);

        $this->assertStringContainsString('optional_scope=', $url);
        $this->assertStringContainsString('business-intelligence', urldecode($url));
    }

    public function test_webhook_rejects_invalid_signature(): void
    {
        config(['hubspot.client_secret' => 'test-secret']);

        $this->postJson(route('webhooks.hubspot'), [
            ['portalId' => 12345, 'subscriptionType' => 'contact.creation'],
        ])->assertUnauthorized();
    }

    public function test_webhook_accepts_valid_v1_signature(): void
    {
        config(['hubspot.client_secret' => 'test-secret']);

        app(IntegrationConnectionService::class)->put(
            $this->tenant,
            IntegrationProvider::HubSpot,
            [
                'status' => IntegrationStatus::Connected->value,
                'portal_id' => '12345',
            ]
        );

        $body = json_encode([[
            'portalId' => 12345,
            'subscriptionType' => 'contact.creation',
            'objectId' => 1,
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
    }
}
