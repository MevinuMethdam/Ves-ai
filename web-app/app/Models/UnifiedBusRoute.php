<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnifiedBusRoute extends Model
{
    protected $fillable = [
        'route_number',
        'origin',
        'destination',
        'corridor_stops',
        'normal_fare_lkr',
        'semi_luxury_fare_lkr',
        'luxury_fare_lkr',
        'operator_type',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'corridor_stops' => 'array',
            'normal_fare_lkr' => 'float',
            'semi_luxury_fare_lkr' => 'float',
            'luxury_fare_lkr' => 'float',
        ];
    }
}
