<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calls', function (Blueprint $table) {
            $table->index(['tenant_id', 'created_at']);
            $table->index('flow_id');
        });
        Schema::table('flows', function (Blueprint $table) {
            $table->index('phone_number');
        });
        Schema::table('flow_versions', function (Blueprint $table) {
            $table->index(['flow_id', 'version']);
        });
        Schema::table('flow_comments', function (Blueprint $table) {
            $table->index('parent_id');
        });
        Schema::table('error_events', function (Blueprint $table) {
            $table->index('resolved_at');
            $table->index('last_seen_at');
        });
    }

    public function down(): void
    {
        Schema::table('error_events', function (Blueprint $table) {
            $table->dropIndex(['resolved_at']);
            $table->dropIndex(['last_seen_at']);
        });
        Schema::table('flow_comments', function (Blueprint $table) {
            $table->dropIndex(['parent_id']);
        });
        Schema::table('flow_versions', function (Blueprint $table) {
            $table->dropIndex(['flow_id', 'version']);
        });
        Schema::table('flows', function (Blueprint $table) {
            $table->dropIndex(['phone_number']);
        });
        Schema::table('calls', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'created_at']);
            $table->dropIndex(['flow_id']);
        });
    }
};
