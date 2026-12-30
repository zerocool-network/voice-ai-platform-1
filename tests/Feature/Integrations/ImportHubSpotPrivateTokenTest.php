<?php

namespace Tests\Feature\Integrations;

use App\Enums\IntegrationProvider;
use App\Enums\IntegrationStatus;
use App\Services\Integrations\IntegrationConnectionService;
use Database\Factories\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImportHubSpotPrivateTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_imports_private_app_token_with_scopes(): void
    {
        $tenant = TenantFactory::new()->create();

        Http::fake([
            'api.hubapi.com/account-info/v3/details' => Http::response([
                'portalId' => 149028747,
            ]),
            'api.hubapi.com/oauth/v2/private-apps/get/access-token-info' => Http::response([
                'scopes' => [
                    'oauth',
                    'crm.objects.contacts.read',
                    'crm.lists.read',
                    'forms',
                    'crm.objects.tickets.read',
                    'crm.objects.tickets.write',
                    'settings.users.read',
                ],
                'hub_id' => 149028747,
            ]),
        ]);

        $this->artisan('hubspot:import-private-token', [
            'token' => 'pat-test-token',
            '--tenant' => $tenant->id,
        ])->assertSuccessful();

        $tenant->refresh();
        $hubspot = $tenant->settings['integrations']['hubspot'];

        $this->assertSame(IntegrationStatus::Connected->value, $hubspot['status']);
        $this->assertSame('private_app', $hubspot['auth_source']);
        $this->assertSame('149028747', $hubspot['portal_id']);
        $this->assertContains('crm.lists.read', $hubspot['scopes']);
        $this->assertContains('settings.users.read', $hubspot['scopes']);
        $this->assertContains('tickets', $hubspot['scopes']);
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/access-token-info')
            && $request->hasHeader('Authorization', 'Bearer pat-test-token'));

        $stored = app(IntegrationConnectionService::class)->get($tenant, IntegrationProvider::HubSpot);
        $this->assertNotEmpty($stored['oauth']['access_token'] ?? null);
    }

    public function test_rejects_invalid_private_token(): void
    {
        $tenant = TenantFactory::new()->create();

        Http::fake([
            'api.hubapi.com/account-info/v3/details' => Http::response(['message' => 'unauthorized'], 401),
        ]);

        $this->artisan('hubspot:import-private-token', [
            'token' => 'bad-token',
            '--tenant' => $tenant->id,
        ])->assertFailed();
    }
}
