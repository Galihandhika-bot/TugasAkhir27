<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'phone', 'password', 'role', 'status', 'google_sub', 'email_verified_at', 'branch_id', 'two_factor_secret', 'two_factor_confirmed_at', 'two_factor_last_used_at'])]
#[Hidden(['password', 'remember_token', 'google_sub', 'two_factor_secret'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    /** Cabang tempat akun admin ini terdaftar (bisa lebih dari satu). */
    public function adminBranches()
    {
        return $this->belongsToMany(Branch::class, 'branch_admin')->withTimestamps();
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin' && $this->status === 'active';
    }

    public function isBranchAdmin(): bool
    {
        return $this->role === 'admin' && $this->status === 'active';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'super_admin'], true) && $this->status === 'active';
    }

    /** Kode pemulihan 2FA (disimpan sebagai hash, sekali pakai). */
    public function twoFactorRecoveryCodes()
    {
        return $this->hasMany(TwoFactorRecoveryCode::class);
    }

    /** Google Authenticator sudah aktif dan terkonfirmasi untuk akun ini. */
    public function hasTwoFactorEnabled(): bool
    {
        return filled($this->two_factor_secret) && $this->two_factor_confirmed_at !== null;
    }

    /** Akun administrator wajib 2FA, akun pelanggan tidak. */
    public function requiresTwoFactor(): bool
    {
        return in_array($this->role, ['admin', 'super_admin'], true);
    }

    public function branchId(): ?int
    {
        return $this->branch_id === null ? null : (int) $this->branch_id;
    }

    /**
     * Admins get the Indonesian branded reset email instead of Laravel's default one.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\AdminResetPasswordNotification((string) $token));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            // Secret TOTP disimpan terenkripsi di kolom text (APP_KEY sebagai kunci).
            'two_factor_secret' => 'encrypted',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_last_used_at' => 'integer',
        ];
    }
}
