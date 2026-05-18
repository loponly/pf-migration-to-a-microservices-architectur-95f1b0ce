<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Deployment extends Model
{
    public const STATUS_LIVE        = 'live';
    public const STATUS_ROLLED_BACK = 'rolled-back';
    public const STATUS_SUPERSEDED  = 'superseded';

    public const VALID_STATUSES = [
        self::STATUS_LIVE,
        self::STATUS_ROLLED_BACK,
        self::STATUS_SUPERSEDED,
    ];

    protected $fillable = [
        'service',
        'revision',
        'commit_sha',
        'deployed_at',
        'status',
    ];

    protected $casts = [
        'deployed_at' => 'datetime',
    ];
}
