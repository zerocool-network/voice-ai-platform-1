<?php

namespace App\Services\Integrations\HubSpot;

use App\Enums\HubSpotObjectType;
use App\Enums\IntegrationProvider;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use App\Services\Integrations\IntegrationConnectionService;
use Illuminate\Support\Facades\Cache;

/**
 * Finds or creates a record without duplicating it.
 *
 * HubSpot search takes several seconds to show a new record, so the ones created here are remembered meanwhile.
 */
class HubSpotRecordDirectory
{
    private const REMEMBER_MINUTES = 10;

    public function __construct(private readonly IntegrationConnectionService $connections) {}

    /**
     * @param  callable(): ?string  $find
     * @param  (callable(): string)|null  $create
     * @return array{id: ?string, created: bool}
     */
    public function resolve(TenantModel $tenant, HubSpotObjectType $type, string $value, callable $find, ?callable $create): array
    {
        $portal = (string) ($this->connections->get($tenant, IntegrationProvider::HubSpot)['portal_id'] ?? '');
        $key = 'hubspot-record:'.hash('sha256', implode('|', [$tenant->id, $portal, $type->value, mb_strtolower($value)]));

        return Cache::lock($key.':lock', 60)->block(30, function () use ($key, $find, $create): array {
            $id = Cache::get($key) ?? $find();

            if ($id !== null || $create === null) {
                return ['id' => $id, 'created' => false];
            }

            $id = $create();
            Cache::put($key, $id, now()->addMinutes(self::REMEMBER_MINUTES));

            return ['id' => $id, 'created' => true];
        });
    }
}
