<?php

namespace App\Console\Commands\Integrations;

use App\Enums\IntegrationProvider;
use App\Enums\IntegrationStatus;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use App\Services\Integrations\IntegrationConnectionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class ImportHubSpotPrivateTokenCommand extends Command
{
    protected $signature = 'hubspot:import-private-token
                            {token : HubSpot Private App access token}
                            {--tenant=00000000-0000-0000-0000-000000000001 : Tenant UUID to connect}';

    protected $description = 'Import a HubSpot Private App token (sandbox/local full-scope development)';

    public function handle(IntegrationConnectionService $connections): int
    {
        $accessToken = trim((string) $this->argument('token'));
        if ($accessToken === '') {
            $this->error('Token is required.');

            return self::FAILURE;
        }

        $tenant = TenantModel::find($this->option('tenant'));
        if ($tenant === null) {
            $this->error('Tenant not found: '.$this->option('tenant'));

            return self::FAILURE;
        }

        $probe = Http::withToken($accessToken)
            ->acceptJson()
            ->get('https://api.hubapi.com/account-info/v3/details');

        if (! $probe->successful()) {
            $this->error('HubSpot rejected the token (HTTP '.$probe->status().'). Check Private App token and portal.');

            return self::FAILURE;
        }

        $portalId = (string) ($probe->json('portalId') ?? $probe->json('hub_id') ?? '');

        $scopes = $this->resolveScopes($accessToken);
        $scopesRead = $scopes !== [];
        if (! $scopesRead) {
            $this->warn('Could not read scopes from token info; storing config hubspot.scopes as expected set.');
            $scopes = array_values(array_filter(config('hubspot.scopes', []), 'is_string'));
        }

        $connections->put($tenant, IntegrationProvider::HubSpot, [
            'oauth' => [
                'access_token' => $accessToken,
                'refresh_token' => null,
                'expires_at' => now()->addYears(10)->timestamp,
            ],
            'portal_id' => $portalId !== '' ? $portalId : null,
            'scopes' => $scopes,
            'status' => IntegrationStatus::Connected->value,
            'connected_at' => now()->toIso8601String(),
            'last_error' => null,
            'auth_source' => 'private_app',
            'sync' => [
                'create_contact' => true,
                'log_call_engagement' => true,
                'create_ticket_on_transfer' => false,
            ],
        ]);

        $this->info('HubSpot Private App connected for tenant '.$tenant->id.' (portal '.$portalId.').');
        $this->line('Scopes stored: '.count($scopes));
        $missing = array_values(array_diff(config('hubspot.scopes', []), $scopes));
        if ($missing !== []) {
            $this->warn('Still missing vs config ('.count($missing).'). Re-edit Private App scopes and re-import:');
            foreach (array_slice($missing, 0, 20) as $scope) {
                $this->line('  ○ '.$scope);
            }
            if (count($missing) > 20) {
                $this->line('  … +'.(count($missing) - 20).' more');
            }
        } elseif ($scopesRead) {
            $this->info('Token covers all config required scopes.');
        }

        return self::SUCCESS;
    }

    /** @return list<string> */
    private function resolveScopes(string $accessToken): array
    {
        $info = Http::withToken($accessToken)->post('https://api.hubapi.com/oauth/v2/private-apps/get/access-token-info', ['tokenKey' => $accessToken]);
        if (! $info->successful()) {
            return [];
        }

        $scopes = $info->json('scopes');
        if (! is_array($scopes)) {
            return [];
        }

        // Private apps list the granular ticket scopes; the rest of the platform asks for the OAuth one.
        if (array_diff(['crm.objects.tickets.read', 'crm.objects.tickets.write'], $scopes) === []) {
            $scopes[] = 'tickets';
        }

        return array_values(array_filter(
            array_map(static fn (mixed $scope): string => is_string($scope) ? trim($scope) : '', $scopes),
            static fn (string $scope): bool => $scope !== '',
        ));
    }
}
