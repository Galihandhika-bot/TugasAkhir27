<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $fallback = DB::table('branches')
            ->where('is_active', true)
            ->orderBy('id')
            ->value('id');

        DB::table('users')
            ->where('role', 'user')
            ->whereNull('branch_id')
            ->orderBy('id')
            ->chunkById(100, function ($users) use ($fallback): void {
                foreach ($users as $user) {
                    $branchId = DB::table('bookings')
                        ->where('user_id', $user->id)
                        ->whereNotNull('branch_id')
                        ->orderByDesc('id')
                        ->value('branch_id')
                        ?? $fallback;

                    if ($branchId !== null) {
                        DB::table('users')->where('id', $user->id)->update(['branch_id' => $branchId]);
                    }
                }
            });
    }

    public function down(): void
    {
        // Data historis tidak dikembalikan ke NULL karena tidak berbahaya.
    }
};
