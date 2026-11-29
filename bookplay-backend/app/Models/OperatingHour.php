<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class OperatingHour extends Model
{
    use HasFactory;
    protected $fillable = ['day_of_week', 'open_time', 'close_time', 'is_open'];
    protected $appends = ['day_name'];

    protected function casts(): array
    {
        return ['day_of_week' => 'integer', 'is_open' => 'boolean'];
    }

    public function getDayNameAttribute(): string
    {
        return [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ][$this->day_of_week] ?? 'Hari tidak dikenal';
    }
}
