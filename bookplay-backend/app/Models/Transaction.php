<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'payment_status',
        'payment_method',
        'amount',
        'paid_at',
        'receipt_sent_at',
        'midtrans_transaction_id',
        'midtrans_order_id',
        'snap_token',
        'midtrans_redirect_url',
        'raw_notification',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_at' => 'datetime',
            'receipt_sent_at' => 'datetime',
            'raw_notification' => 'array',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
