<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingReschedule extends Model
{
    protected $fillable = [
        'booking_id',
        'old_booking_date',
        'old_start_time',
        'old_end_time',
        'new_booking_date',
        'new_start_time',
        'new_end_time',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'old_booking_date' => 'date',
            'new_booking_date' => 'date',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}