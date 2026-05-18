<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Adds last_health_check_at to modules table.
 *
 * Production note: this prototype uses SQLite. In production the modules table
 * lives in a dedicated PostgreSQL database (Central Core Module Registry DB).
 * The column type `timestamp` maps to TIMESTAMP WITHOUT TIME ZONE on PostgreSQL.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('modules', function (Blueprint $table) {
            $table->timestamp('last_health_check_at')->nullable()->after('health_status');
        });
    }

    public function down(): void
    {
        Schema::table('modules', function (Blueprint $table) {
            $table->dropColumn('last_health_check_at');
        });
    }
};
