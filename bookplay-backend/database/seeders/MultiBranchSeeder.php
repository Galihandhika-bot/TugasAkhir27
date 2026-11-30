<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Akun multi-cabang (khusus development).
 *
 * - Super admin  : semua cabang, bisa berpindah cabang.
 * - Admin cabang : terikat ke satu cabang saja.
 *
 * Kredensial di sini hanya untuk lingkungan lokal. Jangan dipakai di produksi.
 */
class MultiBranchSeeder extends Seeder
{
    private const PASSWORD = 'GalihBook2026!';

    public function run(): void
    {
        $gedangan = Branch::query()->firstOrCreate(
            ['code' => Branch::GEDANGAN],
            ['name' => 'PlayBook Gedangan', 'is_active' => true, 'timezone' => 'Asia/Jakarta'],
        );

        $buduran = Branch::query()->firstOrCreate(
            ['code' => Branch::BUDURAN],
            ['name' => 'PlayBook Buduran', 'is_active' => true, 'timezone' => 'Asia/Jakarta'],
        );

        $superAdmin = User::query()->updateOrCreate(
            ['email' => 'galihsugeng03@gmail.com'],
            [
                'name' => 'Galih Sugeng',
                'password' => Hash::make(self::PASSWORD),
                'role' => 'super_admin',
                'status' => 'active',
                'branch_id' => null,
                'email_verified_at' => now(),
            ],
        );

        $buduranAdmin = User::query()->updateOrCreate(
            ['email' => 'galihbudi202@gmail.com'],
            [
                'name' => 'Galih Budi',
                'password' => Hash::make(self::PASSWORD),
                'role' => 'admin',
                'status' => 'active',
                'branch_id' => $buduran->id,
                'email_verified_at' => now(),
            ],
        );

        $gedanganAdmin = User::query()->where('email', 'galihbebas48@gmail.com')->first();

        if ($gedanganAdmin !== null) {
            $gedanganAdmin->update(['role' => 'admin', 'branch_id' => $gedangan->id, 'status' => 'active']);
        }

        $this->command?->info('Akun multi-cabang siap (tanpa menampilkan kata sandi):');
        $this->command?->line("  super_admin  {$superAdmin->email} (semua cabang)");
        $this->command?->line("  admin        {$buduranAdmin->email} ({$buduran->name})");

        if ($gedanganAdmin !== null) {
            $this->command?->line("  admin        {$gedanganAdmin->email} ({$gedangan->name})");
        }
    }
}
