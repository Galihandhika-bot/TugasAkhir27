<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    use HasFactory;

    public const GEDANGAN = 'PSB-GDG';

    public const BUDURAN = 'PSB-BDR';

    protected $fillable = ['code', 'name', 'address', 'city', 'phone', 'email', 'is_active', 'timezone'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function bundles(): HasMany
    {
        return $this->hasMany(Bundle::class);
    }

    public function fnbItems(): HasMany
    {
        return $this->hasMany(FnbItem::class);
    }

    public function operatingHours(): HasMany
    {
        return $this->hasMany(OperatingHour::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function staff(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** Label chip di admin: "Buka" / "Nonaktif". */
    public function statusLabel(): string
    {
        return $this->is_active ? 'Buka' : 'Nonaktif';
    }
}
