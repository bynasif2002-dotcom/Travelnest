<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'type',
        'value',
        'active',
        'expires_at',
        'minimum_amount',
        'usage_limit',
        'used_count',
        'per_user_limit',
        'package_ids',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'active' => 'boolean',
        'expires_at' => 'datetime',
        'minimum_amount' => 'decimal:2',
        'usage_limit' => 'integer',
        'used_count' => 'integer',
        'per_user_limit' => 'integer',
        'package_ids' => 'array',
    ];
}
