<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    use HasFactory;
    protected $fillable = [
        'booking_code', 'user_id', 'branch_id', 'room_id', 'bundle_id', 'booking_date',
        'start_time', 'end_time', 'duration_hours', 'room_price_per_hour',
        'fnb_subtotal', 'bundle_price', 'total_amount', 'status',
        'scan_override_at', 'scan_override_by',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date:Y-m-d',
            'scan_override_at' => 'datetime',
            'duration_hours' => 'integer',
            'room_price_per_hour' => 'integer',
            'fnb_subtotal' => 'integer',
            'bundle_price' => 'integer',
            'total_amount' => 'integer',
        ];
    }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function room(): BelongsTo { return $this->belongsTo(Room::class); }
    public function bundle(): BelongsTo { return $this->belongsTo(Bundle::class); }
    public function items(): HasMany { return $this->hasMany(BookingItem::class); }
    public function transaction(): HasOne { return $this->hasOne(Transaction::class); }
    public function ticket(): HasOne { return $this->hasOne(Ticket::class); }

    public function scanOverrideBy(): BelongsTo { return $this->belongsTo(User::class, 'scan_override_by'); }
    public function reschedules(): HasMany { return $this->hasMany(BookingReschedule::class); }
}
