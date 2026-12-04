<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Tambah akun staf dari web admin (super admin).
 *
 * Aturan validasi dipakai bersama API lewat `StoreStaffRequest` (A1/A6), jadi
 * tes ini menjaga form web tetap setara dengan kontrak `docs/api-admin.md` §15.
 */
class AdminStaffCreateTest extends TestCase
{
    use RefreshDatabase;

    private Branch $gedangan;

    private Branch $sedati;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gedangan = Branch::query()->where('code', 'PSB-GDG')->firstOrFail();
        $this->sedati = Branch::query()->where('code', 'PSB-BDR')->firstOrFail();
    }

    /** @param array<string, mixed> $attributes */
    private function superAdmin(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'super.create@example.test',
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
            'status' => 'active',
            'branch_id' => null,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ], $attributes));
    }

    /** @param array<string, mixed> $attributes */
    private function branchAdmin(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'admin.create@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => $this->gedangan->id,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ], $attributes));
    }

    public function test_super_admin_creates_branch_admin_from_web(): void
    {
        $super = $this->superAdmin();

        $response = $this->actingAs($super)
            ->from(route('admin.staff.index'))
            ->post(route('admin.staff.store'), [
                'name' => 'Staf Web Baru',
                'email' => 'staf.web@example.test',
                'role' => 'admin',
                'branch_id' => $this->sedati->id,
            ])
            ->assertRedirect(route('admin.staff.index'))
            ->assertSessionHasNoErrors();

        $created = User::query()->where('email', 'staf.web@example.test')->firstOrFail();

        $this->assertSame('admin', $created->role);
        $this->assertSame($this->sedati->id, $created->branch_id);
        $this->assertSame('active', $created->status);
        $this->assertNotNull($created->email_verified_at);
        $this->assertNull($created->two_factor_secret);
        $this->assertDatabaseHas('branch_admin', [
            'branch_id' => $this->sedati->id,
            'user_id' => $created->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'staff.store',
            'subject_id' => $created->id,
        ]);

        // Pesan sukses memuat email + kata sandi sementara sekali tampil.
        $message = (string) session('success');
        $this->assertStringContainsString('staf.web@example.test', $message);
        $this->assertStringContainsString('Kata sandi sementara:', $message);

        $temporary = trim((string) preg_replace('/.*Kata sandi sementara: (\S+).*/s', '$1', $message));
        $this->assertTrue(Hash::check($temporary, $created->password));

        $response->assertSessionHas('success');
    }

    public function test_super_admin_creates_super_admin_without_branch(): void
    {
        $super = $this->superAdmin();

        $this->actingAs($super)
            ->from(route('admin.staff.index'))
            ->post(route('admin.staff.store'), [
                'name' => 'Super Web Baru',
                'email' => 'super.web@example.test',
                'role' => 'super_admin',
                'branch_id' => $this->gedangan->id,
            ])
            ->assertRedirect(route('admin.staff.index'))
            ->assertSessionHasNoErrors();

        $created = User::query()->where('email', 'super.web@example.test')->firstOrFail();

        $this->assertSame('super_admin', $created->role);
        $this->assertNull($created->branch_id);
        $this->assertDatabaseMissing('branch_admin', ['user_id' => $created->id]);
    }

    public function test_create_staff_validates_input(): void
    {
        $super = $this->superAdmin();

        $this->actingAs($super)
            ->from(route('admin.staff.index'))
            ->post(route('admin.staff.store'), [
                'name' => '',
                'email' => 'bukan-email',
                'role' => 'operator',
            ])
            ->assertRedirect(route('admin.staff.index'))
            ->assertSessionHasErrors(['name', 'email', 'role']);

        // Peran admin wajib memilih cabang.
        $this->actingAs($super)
            ->from(route('admin.staff.index'))
            ->post(route('admin.staff.store'), [
                'name' => 'Admin Tanpa Cabang',
                'email' => 'tanpa.cabang@example.test',
                'role' => 'admin',
            ])
            ->assertSessionHasErrors(['branch_id']);

        // Email duplikat ditolak.
        $this->actingAs($super)
            ->from(route('admin.staff.index'))
            ->post(route('admin.staff.store'), [
                'name' => 'Duplikat',
                'email' => $super->email,
                'role' => 'super_admin',
            ])
            ->assertSessionHasErrors(['email']);

        $this->assertDatabaseMissing('users', ['email' => 'tanpa.cabang@example.test']);
    }

    public function test_branch_admin_cannot_create_staff(): void
    {
        $admin = $this->branchAdmin();

        $this->actingAs($admin)
            ->from(route('admin.staff.index'))
            ->post(route('admin.staff.store'), [
                'name' => 'Tidak Boleh',
                'email' => 'tidak.boleh.web@example.test',
                'role' => 'admin',
                'branch_id' => $this->gedangan->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'tidak.boleh.web@example.test']);
    }

    public function test_guest_cannot_create_staff(): void
    {
        $this->post(route('admin.staff.store'), [
            'name' => 'Tamu',
            'email' => 'tamu.web@example.test',
            'role' => 'super_admin',
        ])->assertRedirect('/admin/login');

        $this->assertDatabaseMissing('users', ['email' => 'tamu.web@example.test']);
    }
}
