<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnservedPassengerDemand extends Model
{
    protected $fillable = [
        'route',
        'stop',
        'direction',
        'bus_plate',
        'event',
        'crowd_situation',
        'left_behind_range',
        'estimated_count',
        'language',
        'verification',
        'dedup_group_key',
        'reporter_source',
        'anonymous_device_hash',
        'raw_input',
        'confidence',
        'community_points_awarded',
        'reported_at',
    ];

    protected $casts = [
        'estimated_count' => 'integer',
        'confidence' => 'float',
        'community_points_awarded' => 'integer',
        'reported_at' => 'datetime',
    ];
}
