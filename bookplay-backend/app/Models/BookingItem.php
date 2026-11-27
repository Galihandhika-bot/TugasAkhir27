<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BookingItem extends Model
{
    use HasFactory;
    protected $fillable = ['booking_id', 'fnb_item_id', 'item_name', 'unit_price', 'quantity', 'subtotal'];

    protected function casts(): array
    {
        return ['unit_price' => 'integer', 'quantity' => 'integer', 'subtotal' => 'integer'];
    }

    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
    public function fnbItem(): BelongsTo { return $this->belongsTo(FnbItem::class); }
}
