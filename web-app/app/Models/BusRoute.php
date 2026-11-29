<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusRoute extends Model
{
    protected $fillable = [
        'route_number',
        'name',
        'origin',
        'destination',
        'provinces',
        'color_hex',
        'avg_speed_kmh',
        'estimated_trip_minutes',
        'polyline_json',
    ];

    protected function casts(): array
    {
        return [
            'avg_speed_kmh' => 'float',
            'polyline_json' => 'array',
        ];
    }

    public function stops(): HasMany
    {
        return $this->hasMany(BusStop::class)->orderBy('sequence_order');
    }

    public function activeBuses(): HasMany
    {
        return $this->hasMany(ActiveBus::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(CommuterReport::class);
    }
}
