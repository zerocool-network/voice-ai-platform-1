<?php

use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('activity_log')->orderBy('id')->chunkById(500, function (Collection $rows): void {
            $bySubject = $this->tenantIds($rows, 'subject');
            $byCauser = $this->tenantIds($rows, 'causer');

            foreach ($rows as $row) {
                $properties = json_decode($row->properties ?? 'null', true);
                $changes = [];

                $tenantId = $row->tenant_id
                    ?? $properties['tenant_id']
                    ?? $bySubject[$row->subject_type][$row->subject_id]
                    ?? $byCauser[$row->causer_type][$row->causer_id]
                    ?? null;

                if ($tenantId !== $row->tenant_id) {
                    $changes['tenant_id'] = $tenantId;
                }

                if ($row->subject_type === TenantModel::class
                    && (isset($properties['attributes']['settings']) || isset($properties['old']['settings']))) {
                    unset($properties['attributes']['settings'], $properties['old']['settings']);
                    $changes['properties'] = json_encode($properties);
                }

                if ($changes !== []) {
                    DB::table('activity_log')->where('id', $row->id)->update($changes);
                }
            }
        });
    }

    /**
     * Irreversible on purpose: the removed settings contained credentials.
     */
    public function down(): void {}

    /**
     * @param  Collection<int, stdClass>  $rows
     * @return array<string, array<string, string>>
     */
    private function tenantIds(Collection $rows, string $morph): array
    {
        return $rows
            ->whereNull('tenant_id')
            ->whereNotNull("{$morph}_type")
            ->whereNotNull("{$morph}_id")
            ->groupBy("{$morph}_type")
            ->map(function (Collection $group, string $type) use ($morph): array {
                if (! is_subclass_of($type, Model::class)) {
                    return [];
                }

                $table = (new $type)->getTable();
                $column = $type === TenantModel::class ? 'id' : 'tenant_id';

                if (! Schema::hasColumn($table, $column)) {
                    return [];
                }

                return DB::table($table)
                    ->whereIn('id', $group->pluck("{$morph}_id")->unique()->all())
                    ->whereNotNull($column)
                    ->get(['id', "{$column} as owner_id"])
                    ->pluck('owner_id', 'id')
                    ->all();
            })
            ->all();
    }
};
