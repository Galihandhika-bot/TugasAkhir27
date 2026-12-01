<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Satu email admin bisa terdaftar di lebih dari satu cabang.
     * Cabang tempat email terdaftar disimpan di tabel pivot ini.
     */
    public function up(): void
    {
        if (! Schema::hasTable('branch_admin')) {
            Schema::create('branch_admin', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['user_id', 'branch_id']);
            });
        }

        DB::table('users')
            ->whereIn('role', ['admin', 'super_admin'])
            ->whereNotNull('branch_id')
            ->orderBy('id')
            ->chunkById(100, function ($users): void {
                foreach ($users as $user) {
                    DB::table('branch_admin')->insertOrIgnore([
                        'user_id' => $user->id,
                        'branch_id' => $user->branch_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_admin');
    }
};
