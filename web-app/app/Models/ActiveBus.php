<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActiveBus extends Model
{
    protected $fillable = [
        'bus_code',
        'bus_route_id',
        'direction',
        'nearest_landmark',
        'crowd_level',
        'data_source',
        'predicted_lat',
        'predicted_lng',
        'confidence',
        'eta_next_stop_minutes',
        'downstream_etas_json',
        'last_reported_at',
    ];

    protected function casts(): array
    {
        return [
            'predicted_lat' => 'float',
            'predicted_lng' => 'float',
            'confidence' => 'float',
            'downstream_etas_json' => 'array',
            'last_reported_at' => 'datetime',
        ];
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(BusRoute::class, 'bus_route_id');
    }
}
