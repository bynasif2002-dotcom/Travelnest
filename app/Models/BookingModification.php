<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingModification extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'actor_type',
        'actor_id',
        'action',
        'reason',
        'before_values',
        'after_values',
        'ip_address',
    ];

    protected $casts = [
        'before_values' => 'array',
        'after_values' => 'array',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
