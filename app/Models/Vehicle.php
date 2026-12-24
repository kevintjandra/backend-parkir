<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'plate_number',
        'vehicle_type',
        'owner_name',
    ];

    /**
     * Relationships
     */
    public function transactions()
    {
        return $this->hasMany(ParkingTransaction::class);
    }

    public function activeTransaction()
    {
        return $this->hasOne(ParkingTransaction::class)->where('status', 'active');
    }
}
