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
            0 => 'Sunday',
            1 => 'Monday',
            2 => 'Tuesday',
            3 => 'Wednesday',
            4 => 'Thursday',
            5 => 'Friday',
            6 => 'Saturday',
        ][$this->day_of_week] ?? 'Unknown day';
    }
}
