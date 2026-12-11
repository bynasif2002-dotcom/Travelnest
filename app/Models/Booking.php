<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'agency_id',
        'package_id',
        'booking_reference',
        'package_name',
        'travel_date',
        'travellers',
        'amount',
        'discount_amount',
        'coupon_code',
        'currency',
        'status',
        'cancelled_at',
        'cancellation_reason',
        'refund_status',
        'refund_amount',
        'refunded_at',
    ];

    protected $casts = [
        'travel_date' => 'date',
        'travellers' => 'array',
        'amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'cancelled_at' => 'datetime',
        'refunded_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function modifications(): HasMany
    {
        return $this->hasMany(BookingModification::class)->latest();
    }
}
