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
 * Kata sandi TIDAK ditulis di kode. Isi lewat environment:
 *   DEMO_ADMIN_PASSWORD=...
 *   DEMO_SUPER_ADMIN_EMAIL=... (opsional)
 *   DEMO_SEDATI_ADMIN_EMAIL=... (opsional)
 *   DEMO_GEDANGAN_ADMIN_EMAIL=... (opsional)
 */
class MultiBranchSeeder extends Seeder
{
    public function run(): void
    {
        $gedangan = Branch::query()->firstOrCreate(
            ['code' => Branch::GEDANGAN],
            ['name' => 'PlayBook Gedangan', 'is_active' => true, 'timezone' => 'Asia/Jakarta'],
        );

        $sedati = Branch::query()->firstOrCreate(
            ['code' => Branch::BUDURAN],
            ['name' => 'PlayBook Sedati', 'is_active' => true, 'timezone' => 'Asia/Jakarta'],
        );

        $password = (string) env('DEMO_ADMIN_PASSWORD', '');

        if ($password === '') {
            $this->command?->warn('DEMO_ADMIN_PASSWORD kosong: akun demo admin dilewati (tidak ada kata sandi hardcoded).');

            return;
        }

        $superAdminEmail = (string) env('DEMO_SUPER_ADMIN_EMAIL', 'galihsugeng03@gmail.com');
        $sedatiEmail = (string) env('DEMO_SEDATI_ADMIN_EMAIL', 'galihbudi202@gmail.com');
        $gedanganEmail = (string) env('DEMO_GEDANGAN_ADMIN_EMAIL', 'galihbebas48@gmail.com');

        $superAdmin = User::query()->updateOrCreate(
            ['email' => $superAdminEmail],
            [
                'name' => 'Galih Sugeng',
                'password' => Hash::make($password),
                'role' => 'super_admin',
                'status' => 'active',
                'branch_id' => null,
                'email_verified_at' => now(),
            ],
        );

        $sedatiAdmin = User::query()->updateOrCreate(
            ['email' => $sedatiEmail],
            [
                'name' => 'Galih Budi',
                'password' => Hash::make($password),
                'role' => 'admin',
                'status' => 'active',
                'branch_id' => $sedati->id,
                'email_verified_at' => now(),
            ],
        );

        $gedanganAdmin = User::query()->where('email', $gedanganEmail)->first();

        if ($gedanganAdmin !== null) {
            $gedanganAdmin->update(['role' => 'admin', 'branch_id' => $gedangan->id, 'status' => 'active']);
        }

        $this->command?->info('Akun multi-cabang siap (tanpa menampilkan kata sandi):');
        $this->command?->line("  super_admin  {$superAdmin->email} (semua cabang)");
        $this->command?->line("  admin        {$sedatiAdmin->email} ({$sedati->name})");

        if ($gedanganAdmin !== null) {
            $this->command?->line("  admin        {$gedanganAdmin->email} ({$gedangan->name})");
        }
    }
}
