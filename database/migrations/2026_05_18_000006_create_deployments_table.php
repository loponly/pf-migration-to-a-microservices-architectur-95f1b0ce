<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('deployments', function (Blueprint $table) {
            $table->id();
            $table->string('service');           // central-core | module-ai | ...
            $table->string('revision');          // Cloud Run revision name
            $table->string('commit_sha', 64);
            $table->timestamp('deployed_at');
            $table->string('status');            // live | rolled-back | superseded
            $table->timestamps();

            $table->index(['service', 'deployed_at']);
            $table->index(['service', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deployments');
    }
};
