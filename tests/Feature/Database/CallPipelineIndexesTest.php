<?php

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CallPipelineIndexesTest extends TestCase
{
    use RefreshDatabase;

    public function test_frequent_lookups_are_indexed(): void
    {
        $this->assertTrue(Schema::hasIndex('flows', ['phone_number']));
        $this->assertTrue(Schema::hasIndex('calls', ['tenant_id', 'created_at']));
        $this->assertTrue(Schema::hasIndex('calls', ['flow_id']));
        $this->assertTrue(Schema::hasIndex('flow_versions', ['flow_id', 'version']));
        $this->assertTrue(Schema::hasIndex('flow_comments', ['flow_id']));
        $this->assertTrue(Schema::hasIndex('flow_comments', ['parent_id']));
        $this->assertTrue(Schema::hasIndex('error_events', ['last_seen_at']));
    }
}
