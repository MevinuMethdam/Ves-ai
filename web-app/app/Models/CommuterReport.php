<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommuterReport extends Model
{
    protected $fillable = [
        'bus_route_id',
        'route_number',
        'modality',
        'raw_input',
        'detected_destination',
        'nearest_landmark',
        'crowd_level',
        'confidence',
        'privacy_shield_applied',
        'privacy_mask_count',
        'agent_pipeline_json',
        'predicted_lat',
        'predicted_lng',
    ];

    protected function casts(): array
    {
        return [
            'confidence' => 'float',
            'privacy_shield_applied' => 'boolean',
            'agent_pipeline_json' => 'array',
            'predicted_lat' => 'float',
            'predicted_lng' => 'float',
        ];
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(BusRoute::class, 'bus_route_id');
    }
}
