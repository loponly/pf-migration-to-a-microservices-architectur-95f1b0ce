<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventLog extends Model
{
    protected $fillable = [
        'event_id',
        'correlation_id',
        'exchange',
        'routing_key',
        'payload',
        'headers',
        'status',
        'consumer_queue',
        'error',
    ];

    protected $casts = [
        'payload' => 'array',
        'headers' => 'array',
    ];
}
