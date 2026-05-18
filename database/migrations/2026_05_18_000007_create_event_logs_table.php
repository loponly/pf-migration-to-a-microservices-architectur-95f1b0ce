<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('event_logs', function (Blueprint $table) {
            $table->id();
            $table->string('event_id', 64)->unique();
            $table->string('correlation_id', 64)->index();
            $table->string('exchange', 80)->index();
            $table->string('routing_key', 120)->index();
            $table->json('payload')->nullable();
            $table->json('headers')->nullable();
            $table->string('status', 32)->default('published');
            $table->string('consumer_queue', 120)->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
            $table->index(['exchange', 'routing_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_logs');
    }
};
