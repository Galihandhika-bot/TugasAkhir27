<?php

namespace App\Support;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Builder;

/**
 * Cabang yang sedang aktif untuk admin yang login.
 *
 * - super_admin : dari session `admin_active_branch_id` (bisa berpindah).
 * - admin       : selalu cabang miliknya.
 *
 * Data lama yang belum punya `branch_id` (sebelum backfill) tetap ikut tampil
 * supaya migrasi tidak menyembunyikan riwayat.
 */
class BranchContext
{
    private ?Branch $branch = null;

    private bool $resolved = false;

    /** Paksa resolusi ulang (dipakai middleware tiap request). */
    public function refresh(): void
    {
        $this->resolved = false;
        $this->branch = null;
    }

    public function set(?Branch $branch): void
    {
        $this->branch = $branch;
        $this->resolved = true;
    }

    public function branch(): ?Branch
    {
        if (! $this->resolved) {
            $this->resolve();
        }

        return $this->branch;
    }

    public function id(): ?int
    {
        return $this->branch()?->id;
    }

    public function name(): ?string
    {
        return $this->branch()?->name;
    }

    public function isResolved(): bool
    {
        return $this->resolved;
    }

    public function isSuperAdmin(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    /** Super admin sedang melihat gabungan semua cabang. */
    public function isAllBranches(): bool
    {
        return $this->isSuperAdmin() && $this->branch() === null;
    }

    /** Batasi query ke cabang aktif (baris tanpa cabang tetap ikut). */
    public function scope(Builder $query, string $column = 'branch_id'): Builder
    {
        $id = $this->id();

        if ($id === null) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($id, $column): void {
            $query->where($column, $id)->orWhereNull($column);
        });
    }

    /** Batasi query lewat relasi yang punya `branch_id` (mis. tickets -> booking). */
    public function scopeRelation(Builder $query, string $relation, string $column = 'branch_id'): Builder
    {
        $id = $this->id();

        if ($id === null) {
            return $query;
        }

        return $query->whereHas($relation, function (Builder $query) use ($id, $column): void {
            $query->where(function (Builder $query) use ($id, $column): void {
                $query->where($column, $id)->orWhereNull($column);
            });
        });
    }

    /** Cek apakah sebuah baris milik cabang aktif. */
    public function allows(?int $branchId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($branchId === null) {
            return true;
        }

        return $this->id() === $branchId;
    }

    private function resolve(): void
    {
        $this->resolved = true;

        $user = auth()->user();

        if ($user === null || ! $user->isAdmin()) {
            return;
        }

        if ($user->isSuperAdmin()) {
            $sessionId = session('admin_active_branch_id');

            // Super admin mulai tanpa filter: tampilkan gabungan semua cabang.
            if ($sessionId === null) {
                session(['admin_active_branch_id' => 0]);
                $this->branch = null;

                return;
            }

            // Nilai 0 = mode gabungan semua cabang.
            if ((int) $sessionId === 0) {
                $this->branch = null;

                return;
            }

            $branch = $sessionId !== null ? Branch::query()->find($sessionId) : null;

            if ($branch === null) {
                $branch = Branch::query()->orderBy('id')->first();

                if ($branch !== null) {
                    session(['admin_active_branch_id' => $branch->id]);
                }
            }

            $this->branch = $branch;

            return;
        }

        $this->branch = $user->branch ?? Branch::query()->orderBy('id')->first();
    }
}
