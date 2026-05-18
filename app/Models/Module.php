<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Module extends Model
{
    protected $fillable = [
        'name', 'slug', 'internal_url', 'api_version',
        'capabilities', 'health_status', 'last_health_check_at', 'is_active',
    ];

    protected $casts = [
        'capabilities'         => 'array',
        'is_active'            => 'boolean',
        'last_health_check_at' => 'datetime',
    ];
}
