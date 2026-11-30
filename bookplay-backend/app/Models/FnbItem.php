<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FnbItem extends Model
{
    use HasFactory;

    protected $fillable = ['branch_id', 'fnb_category_id', 'name', 'subcategory', 'price', 'quantity', 'is_available'];
    protected $appends = ['category_id'];

    public function getCategoryIdAttribute(): ?int
    {
        return $this->fnb_category_id;
    }

    protected function casts(): array
    {
        return ['price' => 'integer', 'quantity' => 'integer', 'is_available' => 'boolean'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FnbCategory::class, 'fnb_category_id');
    }

    public function bookingItems(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }
}
