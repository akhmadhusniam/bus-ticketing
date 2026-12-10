<?php

namespace App\Models;

use App\Support\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trip extends Model
{
    protected $fillable = [
        'route_id',
        'bus_id',
        'departure_at',
        'arrival_at',
        'base_price',
        'currency',
        'status',
    ];

    protected $casts = [
        'departure_at' => 'datetime',
        'arrival_at'   => 'datetime',
        'amenities'    => 'array',
        'model_year'   => 'integer',
    ];

    public function getVehicleLabelAttribute(): string
    {
        return Vehicle::label($this->manufacturer, $this->vehicle_model, $this->model_year);
    }

    /** Jam berangkat dalam zona kota asal, untuk ditampilkan. */
    public function localDeparture(): \Illuminate\Support\Carbon
    {
        return $this->departure_at->copy()
            ->setTimezone($this->route->origin?->timezone ?: env('APP_DISPLAY_TIMEZONE', 'Asia/Jakarta'));
    }

    /** Jadwal yang belum berangkat dan tidak dibatalkan. */
    public function scopeUpcoming($query)
    {
        return $query->where('status', '!=', 'cancelled')->where('departure_at', '>', now());
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }

    public function bus(): BelongsTo
    {
        return $this->belongsTo(Bus::class);
    }

    public function seats(): HasMany
    {
        return $this->hasMany(TripSeat::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
