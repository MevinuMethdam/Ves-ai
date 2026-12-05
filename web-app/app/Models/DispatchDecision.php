<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DispatchDecision extends Model
{
    protected $fillable = [
        'recommendation_id',
        'route_number',
        'corridor',
        'sector',
        'recommended_action',
        'status',
        'approved_by',
        'impact_snapshot_json',
    ];

    protected $casts = [
        'impact_snapshot_json' => 'array',
    ];
}
