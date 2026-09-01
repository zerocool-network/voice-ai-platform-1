<?php

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PerformanceIndexesTest extends TestCase
{
    use RefreshDatabase;

    private function indexesBy(string $table): array
    {
        return collect(Schema::getIndexes($table))->keyBy('name')->all();
    }

    public function test_critical_call_routing_and_listing_indexes_exist(): void
    {
        $calls = $this->indexesBy('calls');
        $flowName = $calls['calls_tenant_id_created_at_index']['columns'] ?? null;
        $this->assertSame(['tenant_id', 'created_at'], $flowName);

        $flows = $this->indexesBy('flows');
        $this->assertContains('phone_number', $flows['flows_phone_number_index']['columns'] ?? []);
    }

    public function test_secondary_indexes_exist(): void
    {
        $calls = $this->indexesBy('calls');
        $this->assertSame(['flow_id'], $calls['calls_flow_id_index']['columns'] ?? null);

        $versions = $this->indexesBy('flow_versions');
        $this->assertSame(['flow_id', 'version'], $versions['flow_versions_flow_id_version_index']['columns'] ?? null);

        $comments = $this->indexesBy('flow_comments');
        $this->assertSame(['parent_id'], $comments['flow_comments_parent_id_index']['columns'] ?? null);

        $errors = $this->indexesBy('error_events');
        $this->assertContains('resolved_at', $errors['error_events_resolved_at_index']['columns'] ?? []);
        $this->assertContains('last_seen_at', $errors['error_events_last_seen_at_index']['columns'] ?? []);
    }
}
