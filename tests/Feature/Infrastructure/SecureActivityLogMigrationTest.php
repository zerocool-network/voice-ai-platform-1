<?php

namespace Tests\Feature\Infrastructure;

use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use App\Models\User;
use Database\Factories\FlowModelFactory;
use Database\Factories\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SecureActivityLogMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_attributes_existing_rows_and_removes_logged_settings(): void
    {
        $tenant = TenantFactory::new()->create();
        $flow = FlowModelFactory::new()->create(['tenant_id' => $tenant->id]);
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        DB::table('activity_log')->delete();

        $this->insert(1, ['subject_type' => TenantModel::class, 'subject_id' => $tenant->id, 'properties' => json_encode([
            'attributes' => ['name' => 'Acme', 'settings' => ['twilio_auth_token' => 'leaked']],
            'old' => ['settings' => ['twilio_auth_token' => 'older']],
        ])]);
        $this->insert(2, ['subject_type' => $flow::class, 'subject_id' => $flow->id]);
        $this->insert(3, ['causer_type' => User::class, 'causer_id' => (string) $user->id]);
        $this->insert(4, ['properties' => json_encode(['tenant_id' => $tenant->id])]);
        $this->insert(5, ['subject_type' => 'App\\Gone', 'subject_id' => '1']);

        $migration = require database_path('migrations/2026_12_29_160100_attribute_activity_log_to_tenants.php');
        $migration->up();

        $this->assertSame(
            [1 => $tenant->id, 2 => $tenant->id, 3 => $tenant->id, 4 => $tenant->id, 5 => null],
            DB::table('activity_log')->orderBy('id')->pluck('tenant_id', 'id')->all(),
        );
        $this->assertSame(
            ['attributes' => ['name' => 'Acme'], 'old' => []],
            json_decode(DB::table('activity_log')->where('id', 1)->value('properties'), true),
        );
    }

    /** @param array<string, mixed> $values */
    private function insert(int $id, array $values): void
    {
        DB::table('activity_log')->insert(['id' => $id, 'description' => 'row', 'created_at' => now(), ...$values]);
    }
}
