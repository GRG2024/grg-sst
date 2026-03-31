<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->index(['site_id', 'received_at'], 'idx_events_site_received');
            $table->index('client_id', 'idx_events_client_id');
        });

        Schema::table('event_dispatches', function (Blueprint $table) {
            $table->index(['connector_id', 'dispatched_at'], 'idx_dispatches_connector_dispatched');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex('idx_events_site_received');
            $table->dropIndex('idx_events_client_id');
        });

        Schema::table('event_dispatches', function (Blueprint $table) {
            $table->dropIndex('idx_dispatches_connector_dispatched');
        });
    }
};
