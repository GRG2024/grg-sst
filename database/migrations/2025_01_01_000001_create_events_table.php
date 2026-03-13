<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('event_name');
            $table->string('client_id');
            $table->string('source'); // gtm or pixel
            $table->jsonb('payload');
            $table->string('ip_hash')->nullable();
            $table->string('ua_hash')->nullable();
            $table->timestamp('received_at');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index('event_name');
            $table->index('received_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
