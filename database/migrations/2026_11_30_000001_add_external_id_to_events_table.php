<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('external_id', 64)->nullable();
            $table->unique(['site_id', 'event_name', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropUnique(['site_id', 'event_name', 'external_id']);
            $table->dropColumn('external_id');
        });
    }
};
