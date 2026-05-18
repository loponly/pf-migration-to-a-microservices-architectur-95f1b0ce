<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public const VALID_CATEGORIES = [
        'identity',
        'role',
        'permission',
        'financial',
        'module',
        'system',
    ];

    protected $fillable = [
        'correlation_id',
        'actor',
        'event_type',
        'event_category',
        'resource_type',
        'resource_id',
        'payload',
    ];

    protected $casts = [
        'payload' => 'array',
    ];
}
