<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ParkingArea extends Model
{
    use HasFactory;

    protected $fillable = [
        'area_name',
        'capacity',
        'vehicle_type',
        'status',
    ];

    protected $casts = [
        'capacity' => 'integer',
        'status' => 'boolean',
    ];

    protected $appends = [
        'occupied',
        'available',
        'is_full',
    ];

    /**
     * Relationships
     */
    public function transactions()
    {
        return $this->hasMany(ParkingTransaction::class, 'area_id');
    }

    public function activeTransactions()
    {
        return $this->hasMany(ParkingTransaction::class, 'area_id')->where('status', 'active');
    }

    /**
     * Accessors
     */
    public function getOccupiedAttribute()
    {
        return $this->activeTransactions()->count();
    }

    public function getAvailableAttribute()
    {
        return $this->capacity - $this->occupied;
    }

    public function getIsFullAttribute()
    {
        return $this->occupied >= $this->capacity;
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

    public function scopeAvailable($query)
    {
        return $query->whereRaw('(SELECT COUNT(*) FROM parking_transactions WHERE area_id = parking_areas.id AND status = "active") < capacity');
    }
}
