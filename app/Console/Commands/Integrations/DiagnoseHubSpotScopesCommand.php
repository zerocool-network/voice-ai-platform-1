<?php

namespace App\Console\Commands\Integrations;

use App\Enums\HubSpotConsoleModule;
use App\Enums\HubSpotObjectType;
use App\Enums\IntegrationProvider;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use App\Services\Integrations\HubSpot\HubSpotApiClient;
use App\Services\Integrations\IntegrationConnectionService;
use Illuminate\Console\Command;

class DiagnoseHubSpotScopesCommand extends Command
{
    protected $signature = 'hubspot:diagnose-scopes
                            {--tenant=00000000-0000-0000-0000-000000000001 : Tenant UUID}';

    protected $description = 'Compare granted HubSpot token scopes vs config and print a Developer App checklist';

    public function handle(IntegrationConnectionService $connections, HubSpotApiClient $api): int
    {
        $tenant = TenantModel::find($this->option('tenant'));
        if ($tenant === null) {
            $this->error('Tenant not found: '.$this->option('tenant'));

            return self::FAILURE;
        }

        $config = $connections->get($tenant, IntegrationProvider::HubSpot);
        $granted = $api->grantedScopes($tenant);
        $required = array_values(array_filter(config('hubspot.scopes', []), 'is_string'));
        $optional = array_values(array_filter(config('hubspot.optional_scopes', []), 'is_string'));
        $missing = array_values(array_diff($required, $granted));

        $this->info('HubSpot scope diagnosis');
        $this->line('Tenant: '.$tenant->id);
        $this->line('Portal: '.($config['portal_id'] ?? '—'));
        $this->line('Auth: '.($config['auth_source'] ?? '—').' / status='.($config['status'] ?? '—'));
        $this->line('Sandbox note: a sandbox portal does NOT auto-grant scopes. Your OAuth/Private App Auth settings do.');
        $this->newLine();
        $this->line(sprintf('Granted: %d | Config required: %d | Missing: %d', count($granted), count($required), count($missing)));

        if ($granted !== []) {
            $this->newLine();
            $this->comment('Granted scopes:');
            foreach ($granted as $scope) {
                $this->line('  ✓ '.$scope);
            }
        }

        if ($missing !== []) {
            $this->newLine();
            $this->warn('Missing scopes — enable these on HubSpot Developer → your app → Auth, then Reconnect OAuth:');
            foreach ($missing as $scope) {
                $this->line('  ○ '.$scope);
            }
            $this->newLine();
            $this->comment('Copy-paste (space-separated):');
            $this->line(implode(' ', $missing));
        } else {
            $this->info('All config required scopes are present on the token.');
        }

        if ($optional !== []) {
            $this->newLine();
            $this->comment('Optional scopes (authorize optional_scope):');
            foreach ($optional as $scope) {
                $mark = in_array($scope, $granted, true) ? '✓' : '○';
                $this->line("  {$mark} {$scope}");
            }
        }

        $this->newLine();
        $this->comment('Console modules blocked without scopes:');
        foreach (HubSpotConsoleModule::cases() as $module) {
            $need = $module->requiredScopes();
            if ($need === []) {
                continue;
            }
            $lack = array_values(array_diff($need, $granted));
            if ($lack === []) {
                continue;
            }
            $this->line('  · '.$module->value.' needs '.implode(', ', $lack));
        }

        $this->newLine();
        $this->comment('CRM objects blocked without scopes:');
        foreach (HubSpotObjectType::cases() as $type) {
            $lack = array_values(array_diff($type->requiredScopes(), $granted));
            if ($lack === []) {
                continue;
            }
            $this->line('  · '.$type->value.' needs '.implode(', ', $lack));
        }

        $this->newLine();
        $this->info('Sandbox full-access path (recommended for local):');
        $this->line('1. HubSpot sandbox → Settings → Integrations → Private Apps → Create');
        $this->line('2. Check ALL scopes your console needs (or paste missing list above)');
        $this->line('3. php artisan hubspot:import-private-token "pat-..." --tenant='.$tenant->id);
        $this->line('4. Reload HubSpot console — nav unlocks to match token scopes');

        return self::SUCCESS;
    }
}
