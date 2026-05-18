<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Adds event_category to audit_logs.
 * Valid values: identity | role | permission | financial | module | system
 * Backfills existing rows to system.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table("audit_logs", function (Blueprint $table) {
            $table->string("event_category", 32)->default("system")->after("event_type");
        });

        DB::table("audit_logs")
            ->where(function ($q) {
                $q->whereNull("event_category")->orWhere("event_category", "");
            })
            ->update(["event_category" => "system"]);
    }

    public function down(): void
    {
        Schema::table("audit_logs", function (Blueprint $table) {
            $table->dropColumn("event_category");
        });
    }
};
