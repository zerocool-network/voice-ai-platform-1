<?php

namespace App\Infrastructure\Persistence\Eloquent\Activity;

use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;

/**
 * Audit entry owned by one tenant. Entries without a tenant are never shown to anyone.
 *
 * @property string|null $tenant_id
 */
class ActivityModel extends Activity
{
    protected static function booted(): void
    {
        static::creating(function (self $activity): void {
            $activity->tenant_id ??= $activity->resolveTenantId();
        });
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForTenant(Builder $query, ?string $tenantId): Builder
    {
        return $query->whereIn('tenant_id', $tenantId === null ? [] : [$tenantId]);
    }

    private function resolveTenantId(): ?string
    {
        return $this->properties?->get('tenant_id')
            ?? $this->tenantIdOf($this->subject)
            ?? $this->tenantIdOf($this->causer);
    }

    private function tenantIdOf(?Model $model): ?string
    {
        if ($model instanceof TenantModel) {
            return $model->id;
        }

        return $model?->getAttribute('tenant_id');
    }
}
