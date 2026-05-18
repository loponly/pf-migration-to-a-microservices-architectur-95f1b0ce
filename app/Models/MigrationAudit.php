<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MigrationAudit extends Model
{
    protected $table = 'migration_audit';

    protected $fillable = [
        'table_name',
        'mysql_rows',
        'pg_rows',
        'drift',
        'matched',
        'error',
        'last_verified_at',
    ];

    protected $casts = [
        'mysql_rows'       => 'integer',
        'pg_rows'          => 'integer',
        'drift'            => 'integer',
        'matched'          => 'boolean',
        'last_verified_at' => 'datetime',
    ];
}
