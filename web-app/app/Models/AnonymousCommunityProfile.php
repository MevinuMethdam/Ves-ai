<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnonymousCommunityProfile extends Model
{
    protected $fillable = [
        'anonymous_device_hash',
        'points_total',
        'reports_count',
        'last_contribution_at',
    ];

    protected $casts = [
        'points_total' => 'integer',
        'reports_count' => 'integer',
        'last_contribution_at' => 'datetime',
    ];
}
