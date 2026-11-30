n<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Room extends Model
{
    use HasFactory;
    protected $fillable = ['branch_id', 'name', 'type', 'room_category_id', 'price_per_hour', 'quantity', 'status', 'is_closed'];

    protected function casts(): array
    {
        return ['price_per_hour' => 'integer', 'quantity' => 'integer', 'is_closed' => 'boolean'];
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

    public function photos(): HasMany
    {
        return $this->hasMany(RoomPhoto::class)->orderBy('sort_order')->orderBy('id');
    }

    /** Cover photo, falling back to the first uploaded photo. */
    public function coverPhoto(): ?RoomPhoto
    {
        return $this->photos->firstWhere('is_cover', true) ?? $this->photos->first();
    }

    public function coverUrl(): ?string
    {
        // Path relatif supaya klien (Android) bisa menyelesaikannya ke host API-nya sendiri.
        return $this->coverPhoto()?->relativeUrl();
    }

    public function photosForApi(): array
    {
        return $this->photos->map(fn (RoomPhoto $photo) => $photo->toApiArray())->values()->all();
    }
}
