<?php

namespace App\Models;

use App\Support\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bus extends Model
{
    protected $fillable = [
        'operator_id',
        'bus_layout_id',
        'plate_number',
        'manufacturer',
        'vehicle_model',
        'model_year',
        'bus_type',
        'service_mode',
        'amenities',
        'is_active',
    ];

    protected $casts = [
        'amenities'  => 'array',
        'is_active'  => 'boolean',
        'model_year' => 'integer',
    ];

    public function vehicleLabel(): string
    {
        return Vehicle::label($this->manufacturer, $this->vehicle_model, $this->model_year);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function layout(): BelongsTo
    {
        return $this->belongsTo(BusLayout::class, 'bus_layout_id');
    }
}
