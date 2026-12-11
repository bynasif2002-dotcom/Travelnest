<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackageAvailability extends Model
{
    use HasFactory;

    protected $fillable = [
        'package_id',
        'date',
        'capacity',
        'booked',
        'is_blocked',
    ];

    protected $casts = [
        'date' => 'date',
        'capacity' => 'integer',
        'booked' => 'integer',
        'is_blocked' => 'boolean',
    ];

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }
}
