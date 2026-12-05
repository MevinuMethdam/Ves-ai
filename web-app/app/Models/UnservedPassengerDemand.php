<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnservedPassengerDemand extends Model
{
    protected $fillable = [
        'route',
        'stop',
        'direction',
        'event',
        'left_behind_range',
        'estimated_count',
        'language',
        'verification',
        'dedup_group_key',
        'reporter_source',
        'raw_input',
        'confidence',
        'reported_at',
    ];

    protected $casts = [
        'estimated_count' => 'integer',
        'confidence' => 'float',
        'reported_at' => 'datetime',
    ];
}
