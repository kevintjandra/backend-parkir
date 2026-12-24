<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tariff extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_type',
        'initial_rate',
        'hourly_rate',
        'lost_ticket_fee',
        'status',
    ];

    protected $casts = [
        'initial_rate' => 'decimal:2',
        'hourly_rate' => 'decimal:2',
        'lost_ticket_fee' => 'decimal:2',
        'status' => 'boolean',
    ];

    /**
     * Relationships
     */
    public function transactions()
    {
        return $this->hasMany(ParkingTransaction::class);
    }

    /**
     * Scopes
     */
    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function scopeByVehicleType($query, $type)
    {
        return $query->where('vehicle_type', $type);
    }
}
