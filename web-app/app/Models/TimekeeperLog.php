<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TimekeeperLog extends Model
{
    protected $fillable = [
        'log_code',
        'bus_stand_name',
        'officer_badge_id',
        'log_event_type',
        'route_number',
        'corridor_direction',
        'bus_plate',
        'operator_sector',
        'turn_number',
        'waybill_serial',
        'driver_info',
        'conductor_info',
        'scheduled_time',
        'actual_logged_at',
        'variance_status',
        'variance_minutes',
        'crowd_level',
        'headway_remarks',
        'latitude',
        'longitude',
    ];

    protected $casts = [
        'actual_logged_at' => 'datetime',
        'variance_minutes' => 'integer',
        'latitude' => 'float',
        'longitude' => 'float',
    ];
}
