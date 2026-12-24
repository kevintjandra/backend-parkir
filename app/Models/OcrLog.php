<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OcrLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'detected_plate',
        'confirmed_plate',
        'confidence',
        'image_path',
    ];

    protected $casts = [
        'confidence' => 'float',
    ];

    /**
     * Relationships
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
