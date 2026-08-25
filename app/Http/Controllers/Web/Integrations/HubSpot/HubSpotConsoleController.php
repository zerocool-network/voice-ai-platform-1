<?php

namespace App\Http\Controllers\Web\Integrations\HubSpot;

use App\Enums\HubSpotConsoleModule;
use App\Enums\HubSpotObjectType;
use App\Enums\IntegrationProvider;
use App\Http\Controllers\Controller;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use App\Services\Integrations\HubSpot\HubSpotApiClient;
use App\Services\Integrations\HubSpot\HubSpotCrmService;
use App\Services\Integrations\IntegrationConnectionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class HubSpotConsoleController extends Controller
{
    public function __construct(
        private readonly IntegrationConnectionService $connections,
        private readonly HubSpotApiClient $api,
    ) {}

    public function overview(Request $request): Response
    {
        Gate::authorize('viewHubSpot');

        $tenant = TenantModel::findOrFail($request->user()->tenant_id);
        $integration = $this->connections->publicView($tenant, IntegrationProvider::HubSpot);
        $granted = $this->api->grantedScopes($tenant);
        $account = null;
        $apiMeta = null;

        if ($integration['is_connected'] ?? false) {
            $result = $this->api->get($tenant, '/account-info/v3/details');
            $apiMeta = [
                'ok' => $result['ok'],
                'error' => $result['error'],
                'missing_scope' => $result['missing_scope'],
                'rate_limited' => $result['rate_limited'],
            ];
            $account = $result['ok'] ? $result['data'] : null;
        }

        $availability = $this->navAvailability($granted);
        $knownScopes = array_values(array_unique([
            ...config('hubspot.scopes', []),
            ...config('hubspot.optional_scopes', []),
        ]));

        return Inertia::render('Settings/Integrations/HubSpot/Overview', [
            'integration' => $integration,
            'platform_configured' => filled(config('hubspot.client_id')) && filled(config('hubspot.client_secret')),
            'scopes' => [
                'required' => config('hubspot.scopes', []),
                'optional' => config('hubspot.optional_scopes', []),
                'granted' => $granted,
                'missing' => array_values(array_diff(config('hubspot.scopes', []), $granted)),
            ],
            'account' => $account,
            'api_meta' => $apiMeta,
            'object_types' => collect(HubSpotObjectType::cases())
                ->filter(fn (HubSpotObjectType $type) => $this->scopesSatisfied($type->requiredScopes(), $granted))
                ->map(fn (HubSpotObjectType $type) => [
                    'slug' => $type->value,
                    'object_type_id' => $type->objectTypeId(),
                    'group' => $type->group(),
                    'label_key' => $type->labelKey(),
                ])->values(),
            'nav' => $this->navigation($granted),
            'nav_stats' => [
                'available' => $availability['available'],
                'locked' => $availability['locked'],
                'granted_count' => count(array_intersect($granted, $knownScopes)),
                'required_count' => count($knownScopes),
            ],
            'locked_modules' => $availability['locked_modules'],
        ]);
    }

    public function search(Request $request): Response
    {
        Gate::authorize('viewHubSpot');

        $tenant = TenantModel::findOrFail($request->user()->tenant_id);
        $granted = $this->api->grantedScopes($tenant);
        $query = (string) $request->string('q');
        $type = HubSpotObjectType::tryFromSlug((string) $request->string('object', 'contacts'))
            ?? HubSpotObjectType::Contacts;

        $results = ['results' => [], 'total' => 0];
        $apiMeta = ['ok' => true, 'error' => null, 'missing_scope' => false, 'rate_limited' => false];

        if ($query !== '' && ($this->connections->publicView($tenant, IntegrationProvider::HubSpot)['is_connected'] ?? false)) {
            $crm = app(HubSpotCrmService::class);
            $response = $crm->search($tenant, $type, $query);
            $apiMeta = [
                'ok' => $response['ok'],
                'error' => $response['error'],
                'missing_scope' => $response['missing_scope'],
                'rate_limited' => $response['rate_limited'],
            ];
            if ($response['ok'] && is_array($response['data'])) {
                $results = $response['data'];
            }
        }

        return Inertia::render('Settings/Integrations/HubSpot/Search', [
            'integration' => $this->connections->publicView($tenant, IntegrationProvider::HubSpot),
            'query' => $query,
            'object_type' => $type->value,
            'results' => $results,
            'api_meta' => $apiMeta,
            'nav' => $this->navigation($granted),
        ]);
    }

    /**
     * @param  list<string>  $grantedScopes
     * @return list<array{group: string, items: list<array{key: string, href: string, label_key: string}>}>
     */
    public function navigation(array $grantedScopes = []): array
    {
        $groups = [];

        foreach ($this->catalogNavItems() as $item) {
            if (! $this->scopesSatisfied($item['required_scopes'], $grantedScopes)) {
                continue;
            }

            $group = $item['group'];
            if (! isset($groups[$group])) {
                $groups[$group] = [
                    'group' => $group,
                    'items' => [],
                ];
            }

            $groups[$group]['items'][] = [
                'key' => $item['key'],
                'href' => $item['href'],
                'label_key' => $item['label_key'],
            ];
        }

        return array_values(array_filter(
            $groups,
            fn (array $group): bool => $group['items'] !== [],
        ));
    }

    /**
     * @param  list<string>  $grantedScopes
     * @return array{
     *     available: int,
     *     locked: int,
     *     locked_modules: list<array{key: string, label_key: string, missing_scopes: list<string>}>
     * }
     */
    public function navAvailability(array $grantedScopes): array
    {
        $available = 0;
        $lockedModules = [];

        foreach ($this->catalogNavItems() as $item) {
            if ($this->scopesSatisfied($item['required_scopes'], $grantedScopes)) {
                $available++;

                continue;
            }

            $missing = array_values(array_diff($item['required_scopes'], $grantedScopes));
            $lockedModules[] = [
                'key' => $item['key'],
                'label_key' => $item['label_key'],
                'missing_scopes' => $missing !== [] ? $missing : $item['required_scopes'],
            ];
        }

        return [
            'available' => $available,
            'locked' => count($lockedModules),
            'locked_modules' => $lockedModules,
        ];
    }

    /**
     * @return list<array{
     *     key: string,
     *     href: string,
     *     label_key: string,
     *     group: string,
     *     required_scopes: list<string>
     * }>
     */
    private function catalogNavItems(): array
    {
        $items = [
            [
                'key' => 'overview',
                'href' => '/settings/integrations/hubspot',
                'label_key' => HubSpotConsoleModule::Overview->labelKey(),
                'group' => 'overview',
                'required_scopes' => HubSpotConsoleModule::Overview->requiredScopes(),
            ],
            [
                'key' => 'search',
                'href' => '/settings/integrations/hubspot/search',
                'label_key' => HubSpotConsoleModule::Search->labelKey(),
                'group' => 'overview',
                'required_scopes' => HubSpotConsoleModule::Search->requiredScopes(),
            ],
            [
                'key' => 'reporting',
                'href' => '/settings/integrations/hubspot/modules/reporting',
                'label_key' => HubSpotConsoleModule::Reporting->labelKey(),
                'group' => 'overview',
                'required_scopes' => HubSpotConsoleModule::Reporting->requiredScopes(),
            ],
        ];

        foreach (HubSpotObjectType::cases() as $type) {
            $items[] = [
                'key' => 'object:'.$type->value,
                'href' => '/settings/integrations/hubspot/objects/'.$type->value,
                'label_key' => $type->labelKey(),
                'group' => $type->group(),
                'required_scopes' => $type->requiredScopes(),
            ];
        }

        $moduleLinks = [
            HubSpotConsoleModule::Properties,
            HubSpotConsoleModule::Schemas,
            HubSpotConsoleModule::Pipelines,
            HubSpotConsoleModule::Lists,
            HubSpotConsoleModule::Imports,
            HubSpotConsoleModule::Exports,
            HubSpotConsoleModule::Owners,
            HubSpotConsoleModule::Associations,
            HubSpotConsoleModule::Forms,
            HubSpotConsoleModule::MarketingEmails,
            HubSpotConsoleModule::MarketingEvents,
            HubSpotConsoleModule::Transactional,
            HubSpotConsoleModule::Campaigns,
            HubSpotConsoleModule::CommsPrefs,
            HubSpotConsoleModule::Conversations,
            HubSpotConsoleModule::Timeline,
            HubSpotConsoleModule::CmsPages,
            HubSpotConsoleModule::CmsBlogs,
            HubSpotConsoleModule::Hubdb,
            HubSpotConsoleModule::Domains,
            HubSpotConsoleModule::Redirects,
            HubSpotConsoleModule::SiteSearch,
            HubSpotConsoleModule::Files,
            HubSpotConsoleModule::Automation,
            HubSpotConsoleModule::Sequences,
            HubSpotConsoleModule::SettingsUsers,
            HubSpotConsoleModule::BusinessUnits,
            HubSpotConsoleModule::Account,
            HubSpotConsoleModule::Webhooks,
            HubSpotConsoleModule::Extensions,
            HubSpotConsoleModule::Developer,
            HubSpotConsoleModule::Privacy,
            HubSpotConsoleModule::VoiceSync,
        ];

        foreach ($moduleLinks as $module) {
            $href = match ($module) {
                HubSpotConsoleModule::VoiceSync => '/settings/integrations/hubspot/voice-sync',
                default => '/settings/integrations/hubspot/modules/'.$module->value,
            };

            $items[] = [
                'key' => $module->value,
                'href' => $href,
                'label_key' => $module->labelKey(),
                'group' => $module->group(),
                'required_scopes' => $module->requiredScopes(),
            ];
        }

        return $items;
    }

    /**
     * @param  list<string>  $required
     * @param  list<string>  $granted
     */
    private function scopesSatisfied(array $required, array $granted): bool
    {
        if ($required === []) {
            return true;
        }

        if ($granted === []) {
            return false;
        }

        foreach ($required as $scope) {
            if (! in_array($scope, $granted, true)) {
                return false;
            }
        }

        return true;
    }
}
