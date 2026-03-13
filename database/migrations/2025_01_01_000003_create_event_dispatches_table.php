<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_dispatches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('connector_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('pending'); // pending, sent, failed
            $table->smallInteger('status_code')->nullable();
            $table->text('response_body')->nullable();
            $table->tinyInteger('attempts')->default(0);
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamps();

            $table->index(['event_id', 'connector_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_dispatches');
    }
};
