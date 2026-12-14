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
        'guest_count',
        'child_count',
        'base_amount',
        'seasonal_adjustment',
        'group_discount',
        'service_fee',
        'tax_amount',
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
        'guest_count' => 'integer',
        'child_count' => 'integer',
        'base_amount' => 'decimal:2',
        'seasonal_adjustment' => 'decimal:2',
        'group_discount' => 'decimal:2',
        'service_fee' => 'decimal:2',
        'tax_amount' => 'decimal:2',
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
