<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Pelanggan yang belum pernah booking bersifat "bersama": tampil di semua
     * admin cabang. Cabang baru dikunci saat booking pertama dibuat.
     */
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'user')
            ->whereNotNull('branch_id')
            ->whereNotExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('bookings')
                    ->whereColumn('bookings.user_id', 'users.id');
            })
            ->update(['branch_id' => null]);
    }

    public function down(): void
    {
        // Tidak dikembalikan; data historis tetap aman.
    }
};
