<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnifiedBusStop extends Model
{
    protected $fillable = [
        'stop_id',
        'external_id',
        'name_en',
        'name_si',
        'name_ta',
        'latitude',
        'longitude',
        'district',
        'province',
        'stop_type',
        'route_numbers',
        'direction',
        'operator',
        'shelter_available',
        'bench_available',
        'wheelchair_accessible',
        'source',
        'confidence',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'shelter_available' => 'boolean',
            'bench_available' => 'boolean',
            'wheelchair_accessible' => 'boolean',
        ];
    }

    public function getRoutesArrayAttribute(): array
    {
        if (! $this->route_numbers) {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $this->route_numbers))));
    }
}
