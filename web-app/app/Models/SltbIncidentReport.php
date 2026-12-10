<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SltbIncidentReport extends Model
{
    protected $fillable = [
        'ticket_code',
        'anonymous_device_hash',
        'hardware_fingerprint_hash',
        'bus_plate',
        'route_number',
        'incident_types',
        'severity',
        'incident_location',
        'description',
        'photo_evidence',
        'privacy_shield_applied',
        'privacy_masked_faces',
        'community_points_awarded',
        'status',
        'latitude',
        'longitude',
    ];

    protected $casts = [
        'incident_types' => 'array',
        'privacy_shield_applied' => 'boolean',
        'privacy_masked_faces' => 'integer',
        'community_points_awarded' => 'integer',
        'latitude' => 'float',
        'longitude' => 'float',
    ];
}
