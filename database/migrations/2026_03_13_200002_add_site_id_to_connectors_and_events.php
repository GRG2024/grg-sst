<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('connectors', function (Blueprint $table) {
            $table->foreignId('site_id')->nullable()->after('id')->constrained()->cascadeOnDelete();

            // Change slug unique constraint from global to per-site
            $table->dropUnique(['slug']);
            $table->unique(['site_id', 'slug']);
        });

        Schema::table('events', function (Blueprint $table) {
            $table->foreignId('site_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('connectors', function (Blueprint $table) {
            $table->dropUnique(['site_id', 'slug']);
            $table->unique(['slug']);
            $table->dropConstrainedForeignId('site_id');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('site_id');
        });
    }
};
