<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminUsersListTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_registration_appears_in_branch_admin_user_list(): void
    {
        Mail::fake();

        $branch = Branch::query()->where('code', 'PSB-BDR')->firstOrFail();

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Pelanggan Baru',
            'email' => 'pelanggan.baru@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'branch_id' => $branch->id,
        ])->assertCreated();

        $this->assertDatabaseHas('users', [
            'email' => 'pelanggan.baru@example.test',
            'branch_id' => $branch->id,
            'role' => 'user',
        ]);

        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => $branch->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('pelanggan.baru@example.test');
    }

    public function test_registration_without_branch_is_shared_across_branches(): void
    {
        Mail::fake();

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Tanpa Cabang',
            'email' => 'tanpa.cabang@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated();

        $user = User::query()->where('email', 'tanpa.cabang@example.test')->firstOrFail();
        $this->assertNull($user->branch_id);

        $buduran = Branch::query()->where('code', 'PSB-BDR')->firstOrFail();
        $admin = User::factory()->create([
            'role' => 'admin', 'status' => 'active', 'branch_id' => $buduran->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('tanpa.cabang@example.test');
    }

    public function test_customer_with_gedangan_booking_is_visible_to_buduran_admin(): void
    {
        $gedangan = Branch::query()->where('code', 'PSB-GDG')->firstOrFail();
        $buduran = Branch::query()->where('code', 'PSB-BDR')->firstOrFail();

        $customer = User::factory()->create([
            'role' => 'user', 'status' => 'active', 'branch_id' => $gedangan->id,
        ]);
        $room = Room::factory()->create([
            'quantity' => 5, 'status' => 'Available', 'branch_id' => $gedangan->id,
        ]);
        $booking = Booking::factory()->for($customer)->for($room)->create([
            'branch_id' => $gedangan->id,
            'booking_code' => 'BK-BUDURAN-VIEW',
            'booking_date' => now()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'duration_hours' => 2,
        ]);

        $admin = User::factory()->create([
            'role' => 'admin', 'status' => 'active', 'branch_id' => $buduran->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee($customer->email);

        $this->actingAs($admin)
            ->get(route('admin.users.show', $customer))
            ->assertOk()
            ->assertDontSee($booking->booking_code);
    }

    public function test_new_registration_is_visible_to_both_branch_admins_immediately(): void
    {
        Mail::fake();

        $gedangan = Branch::query()->where('code', 'PSB-GDG')->firstOrFail();
        $buduran = Branch::query()->where('code', 'PSB-BDR')->firstOrFail();

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Dua Cabang',
            'email' => 'dua.cabang@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'branch_id' => $buduran->id,
        ])->assertCreated();

        foreach ([$gedangan, $buduran] as $branch) {
            $admin = User::factory()->create([
                'role' => 'admin', 'status' => 'active', 'branch_id' => $branch->id,
            ]);

            $this->actingAs($admin)
                ->get(route('admin.users.index'))
                ->assertOk()
                ->assertSee('dua.cabang@example.test');

            $customer = User::query()->where('email', 'dua.cabang@example.test')->firstOrFail();
            $this->actingAs($admin)
                ->get(route('admin.users.show', $customer))
                ->assertOk()
                ->assertSee('Dua Cabang');
        }
    }
}
