<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Bundle extends Model
{
    use HasFactory;
    protected $fillable = ['branch_id', 'name', 'included_description', 'price', 'room_type', 'room_category_id', 'duration_hours', 'is_active'];

    protected function casts(): array
    {
        return ['price' => 'integer', 'duration_hours' => 'integer', 'is_active' => 'boolean'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(RoomCategory::class, 'room_category_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function fnbItems(): BelongsToMany
    {
        return $this->belongsToMany(FnbItem::class, 'bundle_fnb_items')
            ->withPivot('quantity')
            ->withTimestamps();
    }
}