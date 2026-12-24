<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class ParkingTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'area_id',
        'tariff_id',
        'entry_user_id',
        'exit_user_id',
        'entry_time',
        'exit_time',
        'duration_minutes',
        'parking_fee',
        'penalty',
        'total_fee',
        'status',
    ];

    protected $casts = [
        'entry_time' => 'datetime',
        'exit_time' => 'datetime',
        'duration_minutes' => 'integer',
        'parking_fee' => 'decimal:2',
        'penalty' => 'decimal:2',
        'total_fee' => 'decimal:2',
    ];

    /**
     * Relationships
     */
    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function area()
    {
        return $this->belongsTo(ParkingArea::class, 'area_id');
    }

    public function tariff()
    {
        return $this->belongsTo(Tariff::class);
    }

    public function entryUser()
    {
        return $this->belongsTo(User::class, 'entry_user_id');
    }

    public function exitUser()
    {
        return $this->belongsTo(User::class, 'exit_user_id');
    }

    public function payment()
    {
        return $this->hasOne(Payment::class, 'transaction_id');
    }

    /**
     * Scopes
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeToday($query)
    {
        return $query->whereDate('entry_time', Carbon::today());
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('entry_time', [$startDate, $endDate]);
    }

    /**
     * Calculate parking fee based on duration and tariff
     */
    public function calculateFee()
    {
        if (!$this->exit_time || !$this->tariff) {
            return 0;
        }

        $entryTime = Carbon::parse($this->entry_time);
        $exitTime = Carbon::parse($this->exit_time);
        
        $this->duration_minutes = $entryTime->diffInMinutes($exitTime);
        $hours = max(1, ceil($this->duration_minutes / 60));
        
        $this->parking_fee = $hours * $this->tariff->hourly_rate;
        $this->total_fee = $this->parking_fee + $this->penalty;
        
        return $this->total_fee;
    }
}
