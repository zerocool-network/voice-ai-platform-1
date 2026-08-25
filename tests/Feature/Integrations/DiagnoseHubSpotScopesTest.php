<?php

namespace Tests\Feature\Integrations;

use App\Enums\IntegrationProvider;
use App\Enums\IntegrationStatus;
use App\Services\Integrations\IntegrationConnectionService;
use Database\Factories\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiagnoseHubSpotScopesTest extends TestCase
{
    use RefreshDatabase;

    public function test_diagnose_scopes_command_reports_missing(): void
    {
        $tenant = TenantFactory::new()->create();

        app(IntegrationConnectionService::class)->put($tenant, IntegrationProvider::HubSpot, [
            'status' => IntegrationStatus::Connected->value,
            'portal_id' => '149028747',
            'auth_source' => 'oauth',
            'scopes' => ['oauth', 'crm.objects.contacts.read'],
            'oauth' => [
                'access_token' => 'tok',
                'refresh_token' => 'ref',
                'expires_at' => now()->addHour()->timestamp,
            ],
        ]);

        $this->artisan('hubspot:diagnose-scopes', ['--tenant' => $tenant->id])
            ->expectsOutputToContain('Missing scopes')
            ->expectsOutputToContain('crm.lists.read')
            ->expectsOutputToContain('hubspot:import-private-token')
            ->assertSuccessful();
    }
}
