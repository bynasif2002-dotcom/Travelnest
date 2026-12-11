<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'booking_id',
        'amount',
        'currency',
        'payment_method',
        'transaction_id',
        'reference_no',        // Alternative reference number for simple payments
        'status',              // paid, unpaid, failed
        'paid_at',             // Timestamp when payment was completed
        'gateway_response',
        'refund_status',
        'refunded_amount',
        'refund_reference',
        'refund_response',
        'refunded_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'gateway_response' => 'array',
        'refund_response' => 'array',
        'paid_at' => 'datetime',  // Cast paid_at to datetime for easy formatting
        'refunded_amount' => 'decimal:2',
        'refunded_at' => 'datetime',
    ];

    public function isPaid(): bool
    {
        return in_array($this->status, ['paid', 'success'], true);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(PaymentLog::class);
    }
}
