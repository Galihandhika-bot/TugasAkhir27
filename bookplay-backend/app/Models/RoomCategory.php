<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RoomCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'is_active',
        'price_per_hour',
        'tv_size_inch',
        'playstation_count',
        'controller_count',
        'seat_type',
        'description',
        'privacy_type',
        'additional_facilities',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'price_per_hour' => 'integer',
            'tv_size_inch' => 'integer',
            'playstation_count' => 'integer',
            'controller_count' => 'integer',
            'privacy_type' => 'string',
        ];
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function bundles(): HasMany
    {
        return $this->hasMany(Bundle::class);
    }

    public function facilities(): HasMany
    {
        return $this->hasMany(RoomFacility::class, 'room_category_id')->orderBy('sort_order');
    }

    public function activeFacilities(): HasMany
    {
        return $this->hasMany(RoomFacility::class, 'room_category_id')
            ->where('is_active', true)
            ->orderBy('sort_order');
    }
}