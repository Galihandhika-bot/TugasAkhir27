<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Kode pemulihan 2FA. Yang disimpan hanya hash (bcrypt) dan hanya boleh dipakai sekali.
 */
class TwoFactorRecoveryCode extends Model
{
    protected $fillable = ['user_id', 'code_hash', 'used_at'];

    protected function casts(): array
    {
        return [
            'used_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isUsed(): bool
    {
        return $this->used_at !== null;
    }
}
