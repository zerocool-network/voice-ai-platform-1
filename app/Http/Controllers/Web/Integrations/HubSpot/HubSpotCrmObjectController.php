<?php

namespace App\Http\Controllers\Web\Integrations\HubSpot;

use App\Enums\HubSpotObjectType;
use App\Enums\IntegrationProvider;
use App\Http\Controllers\Controller;
use App\Http\Requests\Integrations\HubSpot\BatchHubSpotObjectRequest;
use App\Http\Requests\Integrations\HubSpot\StoreHubSpotObjectRequest;
use App\Http\Requests\Integrations\HubSpot\UpdateHubSpotObjectRequest;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use App\Services\Integrations\HubSpot\HubSpotApiClient;
use App\Services\Integrations\HubSpot\HubSpotCrmService;
use App\Services\Integrations\HubSpot\HubSpotModuleService;
use App\Services\Integrations\IntegrationConnectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class HubSpotCrmObjectController extends Controller
{
    public function __construct(
        private readonly IntegrationConnectionService $connections,
        private readonly HubSpotCrmService $crm,
        private readonly HubSpotModuleService $modules,
        private readonly HubSpotApiClient $api,
        private readonly HubSpotConsoleController $console,
    ) {}

    public function index(Request $request, string $objectType): Response|RedirectResponse
    {
        Gate::authorize('viewHubSpot');

        if ($redirect = $this->redirectLegacyUsersObject($objectType)) {
            return $redirect;
        }

        $type = HubSpotObjectType::tryFromSlug($objectType);
        abort_if($type === null, 404);

        $tenant = TenantModel::findOrFail($request->user()->tenant_id);
        $integration = $this->connections->publicView($tenant, IntegrationProvider::HubSpot);

        $records = ['results' => [], 'paging' => null];
        $properties = ['results' => []];
        $apiMeta = ['ok' => true, 'error' => null, 'missing_scope' => false, 'rate_limited' => false];

        if ($integration['is_connected'] ?? false) {
            $list = $this->crm->list(
                $tenant,
                $type,
                after: $request->string('after')->toString() ?: null,
                limit: (int) $request->integer('limit', 25),
            );
            $apiMeta = [
                'ok' => $list['ok'],
                'error' => $list['error'],
                'missing_scope' => $list['missing_scope'],
                'rate_limited' => $list['rate_limited'],
            ];
            if ($list['ok'] && is_array($list['data'])) {
                $records = $list['data'];
            }

            $props = $this->modules->propertiesForObject($tenant, $type->apiPath());
            if ($props['ok'] && is_array($props['data'])) {
                $properties = $props['data'];
            }
        }

        return Inertia::render('Settings/Integrations/HubSpot/Crm/ObjectIndex', [
            'integration' => $integration,
            'object_type' => [
                'slug' => $type->value,
                'object_type_id' => $type->objectTypeId(),
                'group' => $type->group(),
                'label_key' => $type->labelKey(),
                'default_properties' => $type->defaultProperties(),
            ],
            'records' => $records,
            'properties' => $properties,
            'filters' => $request->only(['after', 'limit', 'q']),
            'api_meta' => $this->enrichScopeMeta($tenant, $type, $apiMeta),
            'nav' => $this->console->navigation($this->api->grantedScopes($tenant)),
        ]);
    }

    public function show(Request $request, string $objectType, string $id): Response|RedirectResponse
    {
        Gate::authorize('viewHubSpot');

        if ($redirect = $this->redirectLegacyUsersObject($objectType)) {
            return $redirect;
        }

        $type = HubSpotObjectType::tryFromSlug($objectType);
        abort_if($type === null, 404);

        $tenant = TenantModel::findOrFail($request->user()->tenant_id);
        $integration = $this->connections->publicView($tenant, IntegrationProvider::HubSpot);

        $record = null;
        $associations = [];
        $apiMeta = ['ok' => true, 'error' => null, 'missing_scope' => false, 'rate_limited' => false];

        if ($integration['is_connected'] ?? false) {
            $result = $this->crm->get($tenant, $type, $id, associations: ['contacts', 'companies', 'deals', 'tickets']);
            $apiMeta = [
                'ok' => $result['ok'],
                'error' => $result['error'],
                'missing_scope' => $result['missing_scope'],
                'rate_limited' => $result['rate_limited'],
            ];
            if ($result['ok']) {
                $record = $result['data'];
                $associations = is_array($record['associations'] ?? null) ? $record['associations'] : [];
            }
        }

        return Inertia::render('Settings/Integrations/HubSpot/Crm/ObjectShow', [
            'integration' => $integration,
            'object_type' => [
                'slug' => $type->value,
                'object_type_id' => $type->objectTypeId(),
                'label_key' => $type->labelKey(),
                'default_properties' => $type->defaultProperties(),
            ],
            'record' => $record,
            'associations' => $associations,
            'api_meta' => $this->enrichScopeMeta($tenant, $type, $apiMeta),
            'nav' => $this->console->navigation($this->api->grantedScopes($tenant)),
        ]);
    }

    public function store(StoreHubSpotObjectRequest $request, string $objectType): RedirectResponse
    {
        Gate::authorize('manageHubSpot');

        if ($redirect = $this->redirectLegacyUsersObject($objectType)) {
            return $redirect;
        }

        $type = HubSpotObjectType::tryFromSlug($objectType);
        abort_if($type === null, 404);

        $tenant = TenantModel::findOrFail($request->user()->tenant_id);
        $result = $this->crm->create($tenant, $type, $request->validated('properties'));

        if (! $result['ok']) {
            return back()->with('error', $result['error'] ?? __('ui.flash_create_record_failed'));
        }

        $id = is_array($result['data']) ? ($result['data']['id'] ?? null) : null;

        return $id
            ? redirect()->route('settings.integrations.hubspot.objects.show', [$type->value, $id])
                ->with('success', __('ui.flash_record_created'))
            : back()->with('success', __('ui.flash_record_created'));
    }

    public function update(UpdateHubSpotObjectRequest $request, string $objectType, string $id): RedirectResponse
    {
        Gate::authorize('manageHubSpot');

        if ($redirect = $this->redirectLegacyUsersObject($objectType)) {
            return $redirect;
        }

        $type = HubSpotObjectType::tryFromSlug($objectType);
        abort_if($type === null, 404);

        $tenant = TenantModel::findOrFail($request->user()->tenant_id);
        $result = $this->crm->update($tenant, $type, $id, $request->validated('properties'));

        return $result['ok']
            ? back()->with('success', __('ui.flash_record_updated'))
            : back()->with('error', $result['error'] ?? __('ui.flash_update_record_failed'));
    }

    public function destroy(Request $request, string $objectType, string $id): RedirectResponse
    {
        Gate::authorize('manageHubSpot');

        if ($redirect = $this->redirectLegacyUsersObject($objectType)) {
            return $redirect;
        }

        $type = HubSpotObjectType::tryFromSlug($objectType);
        abort_if($type === null, 404);

        $tenant = TenantModel::findOrFail($request->user()->tenant_id);
        $result = $this->crm->archive($tenant, $type, $id);

        return $result['ok']
            ? redirect()->route('settings.integrations.hubspot.objects.index', $type->value)
                ->with('success', __('ui.flash_record_archived'))
            : back()->with('error', $result['error'] ?? __('ui.flash_archive_failed'));
    }

    public function batch(BatchHubSpotObjectRequest $request, string $objectType): RedirectResponse
    {
        Gate::authorize('manageHubSpot');

        if ($redirect = $this->redirectLegacyUsersObject($objectType)) {
            return $redirect;
        }

        $type = HubSpotObjectType::tryFromSlug($objectType);
        abort_if($type === null, 404);

        $tenant = TenantModel::findOrFail($request->user()->tenant_id);
        $data = $request->validated();

        $result = $data['action'] === 'archive'
            ? $this->crm->batchArchive($tenant, $type, $data['ids'])
            : $this->crm->batchUpdate($tenant, $type, array_map(
                fn (string $id) => ['id' => $id, 'properties' => $data['properties'] ?? []],
                $data['ids']
            ));

        return $result['ok']
            ? back()->with('success', __('ui.flash_batch_completed'))
            : back()->with('error', $result['error'] ?? __('ui.flash_batch_failed'));
    }

    public function associate(Request $request, string $objectType, string $id): RedirectResponse
    {
        Gate::authorize('manageHubSpot');

        if ($redirect = $this->redirectLegacyUsersObject($objectType)) {
            return $redirect;
        }

        $type = HubSpotObjectType::tryFromSlug($objectType);
        abort_if($type === null, 404);

        $data = $request->validate([
            'to_object_type' => ['required', 'string'],
            'to_id' => ['required', 'string'],
            'association_type_id' => ['sometimes', 'integer'],
        ]);

        $tenant = TenantModel::findOrFail($request->user()->tenant_id);
        $result = $this->crm->createAssociation(
            $tenant,
            $type,
            $id,
            $data['to_object_type'],
            $data['to_id'],
            (int) ($data['association_type_id'] ?? 1),
        );

        return $result['ok']
            ? back()->with('success', __('ui.flash_association_created'))
            : back()->with('error', $result['error'] ?? __('ui.flash_association_failed'));
    }

    public function dissociate(Request $request, string $objectType, string $id): RedirectResponse
    {
        Gate::authorize('manageHubSpot');

        if ($redirect = $this->redirectLegacyUsersObject($objectType)) {
            return $redirect;
        }

        $type = HubSpotObjectType::tryFromSlug($objectType);
        abort_if($type === null, 404);

        $data = $request->validate([
            'to_object_type' => ['required', 'string'],
            'to_id' => ['required', 'string'],
        ]);

        $tenant = TenantModel::findOrFail($request->user()->tenant_id);
        $result = $this->crm->deleteAssociation(
            $tenant,
            $type,
            $id,
            $data['to_object_type'],
            $data['to_id'],
        );

        return $result['ok']
            ? back()->with('success', __('ui.flash_association_removed'))
            : back()->with('error', $result['error'] ?? __('ui.flash_dissociate_failed'));
    }

    private function redirectLegacyUsersObject(string $objectType): ?RedirectResponse
    {
        if ($objectType !== 'users') {
            return null;
        }

        return redirect()->route('settings.integrations.hubspot.modules.show', 'settings-users');
    }

    /**
     * @param  array{ok: bool, error: ?string, missing_scope: bool, rate_limited: bool}  $apiMeta
     * @return array{
     *     ok: bool,
     *     error: ?string,
     *     missing_scope: bool,
     *     rate_limited: bool,
     *     required_scopes?: list<string>,
     *     granted_scopes?: list<string>,
     *     missing_scopes?: list<string>
     * }
     */
    private function enrichScopeMeta(TenantModel $tenant, HubSpotObjectType $type, array $apiMeta): array
    {
        if (! $apiMeta['missing_scope']) {
            return $apiMeta;
        }

        $required = $type->requiredScopes();
        $granted = $this->api->grantedScopes($tenant);
        $missing = array_values(array_diff($required, $granted));

        return [
            ...$apiMeta,
            'required_scopes' => $required,
            'granted_scopes' => $granted,
            'missing_scopes' => $missing !== [] ? $missing : $required,
        ];
    }
}
