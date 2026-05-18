<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('migration_audit', function (Blueprint $table) {
            $table->id();
            $table->string('table_name')->index();
            $table->unsignedBigInteger('mysql_rows')->default(0);
            $table->unsignedBigInteger('pg_rows')->default(0);
            $table->bigInteger('drift')->default(0);
            $table->boolean('matched')->default(true);
            $table->text('error')->nullable();
            $table->timestamp('last_verified_at')->nullable();
            $table->timestamps();

            $table->unique('table_name', 'migration_audit_table_name_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('migration_audit');
    }
};
