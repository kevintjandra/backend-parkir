<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_id',
        'payment_method',
        'amount',
        'amount_received',
        'change',
        'status',
        'payment_time',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'amount_received' => 'decimal:2',
        'change' => 'decimal:2',
        'payment_time' => 'datetime',
    ];

    /**
     * Relationships
     */
    public function transaction()
    {
        return $this->belongsTo(ParkingTransaction::class, 'transaction_id');
    }

    /**
     * Scopes
     */
    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    public function scopeToday($query)
    {
        return $query->whereDate('payment_time', now()->toDateString());
    }
}
