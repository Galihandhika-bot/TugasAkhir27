<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\Bundle;
use App\Models\FnbCategory;
use App\Models\FnbItem;
use App\Models\OperatingHour;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiBranchTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create(['role' => 'user', 'status' => 'active']);
    }

    private function gedangan(): Branch
    {
        return Branch::query()->where('code', Branch::GEDANGAN)->firstOrFail();
    }

    private function buduran(): Branch
    {
        return Branch::query()->where('code', Branch::BUDURAN)->firstOrFail();
    }

    private function openHours(Branch $branch): void
    {
        OperatingHour::query()->where('branch_id', $branch->id)->delete();

        foreach (range(0, 6) as $day) {
            OperatingHour::query()->create([
                'branch_id' => $branch->id,
                'day_of_week' => $day,
                'open_time' => '10:00',
                'close_time' => '23:00',
                'is_open' => true,
            ]);
        }
    }

    public function test_branches_endpoint_returns_only_active_branches(): void
    {
        Branch::query()->create(['code' => 'PSB-OFF', 'name' => 'PlayBook Tutup', 'is_active' => false]);

        $this->actingAs($this->user(), 'sanctum')
            ->getJson('/api/v1/branches')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['name' => 'PlayBook Gedangan'])
            ->assertJsonFragment(['name' => 'PlayBook Buduran'])
            ->assertJsonMissing(['name' => 'PlayBook Tutup']);
    }

    public function test_catalog_endpoints_are_filtered_by_branch_id(): void
    {
        $branch = $this->buduran();
        $this->openHours($branch);

        Room::factory()->create(['branch_id' => $this->gedangan()->id, 'name' => 'Gedangan Room']);
        Room::factory()->create(['branch_id' => $branch->id, 'name' => 'Buduran Room']);

        Bundle::factory()->create(['branch_id' => $this->gedangan()->id, 'name' => 'Paket Gedangan']);
        Bundle::factory()->create(['branch_id' => $branch->id, 'name' => 'Paket Buduran']);

        $category = FnbCategory::factory()->create(['name' => 'Minuman']);
        FnbItem::factory()->for($category, 'category')->create([
            'branch_id' => $this->gedangan()->id, 'name' => 'Teh Gedangan', 'quantity' => 5,
        ]);
        FnbItem::factory()->for($category, 'category')->create([
            'branch_id' => $branch->id, 'name' => 'Teh Buduran', 'quantity' => 5,
        ]);

        $user = $this->user();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/rooms?branch_id='.$branch->id)
            ->assertOk()
            ->assertSee('Buduran Room')
            ->assertDontSee('Gedangan Room');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/bundles?branch_id='.$branch->id)
            ->assertOk()
            ->assertSee('Paket Buduran')
            ->assertDontSee('Paket Gedangan');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/fnb/categories?branch_id='.$branch->id)
            ->assertOk()
            ->assertSee('Teh Buduran')
            ->assertDontSee('Teh Gedangan');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/operating-hours?branch_id='.$branch->id)
            ->assertOk()
            ->assertJsonCount(7, 'data')
            ->assertJsonPath('data.0.is_open', true);
    }

    public function test_unknown_or_inactive_branch_is_rejected(): void
    {
        Branch::query()->create(['code' => 'PSB-OFF', 'name' => 'PlayBook Tutup', 'is_active' => false]);

        $this->actingAs($this->user(), 'sanctum')
            ->getJson('/api/v1/rooms?branch_id=999999')
            ->assertStatus(422)
            ->assertJsonPath('errors.branch_id.0', 'Cabang tidak ditemukan atau sedang tidak aktif.');
    }

    public function test_booking_stores_branch_and_payload_includes_it(): void
    {
        $branch = $this->buduran();
        $this->openHours($branch);
        $room = Room::factory()->create([
            'branch_id' => $branch->id,
            'name' => 'Buduran VIP',
            'price_per_hour' => 50000,
            'quantity' => 1,
        ]);

        $response = $this->actingAs($this->user(), 'sanctum')->postJson('/api/v1/bookings', [
            'branch_id' => $branch->id,
            'room_id' => $room->id,
            'booking_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'duration_hours' => 2,
            'payment_method' => 'cash_at_counter',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.branch.id', $branch->id)
            ->assertJsonPath('data.branch.name', 'PlayBook Buduran');

        $this->assertDatabaseHas('bookings', [
            'id' => $response->json('data.id'),
            'branch_id' => $branch->id,
        ]);
    }

    public function test_room_from_another_branch_cannot_be_booked(): void
    {
        $this->openHours($this->buduran());
        $room = Room::factory()->create(['branch_id' => $this->gedangan()->id, 'quantity' => 1]);

        $this->actingAs($this->user(), 'sanctum')->postJson('/api/v1/bookings', [
            'branch_id' => $this->buduran()->id,
            'room_id' => $room->id,
            'booking_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'duration_hours' => 2,
            'payment_method' => 'cash_at_counter',
        ])->assertStatus(422)
            ->assertJsonPath('errors.room_id.0', 'Ruangan bukan milik cabang yang dipilih.');
    }

    public function test_ticket_and_transaction_payloads_include_branch(): void
    {
        $branch = $this->buduran();
        $this->openHours($branch);
        $room = Room::factory()->create(['branch_id' => $branch->id, 'quantity' => 1]);

        $user = $this->user();

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/bookings', [
            'branch_id' => $branch->id,
            'room_id' => $room->id,
            'booking_date' => now()->addDay()->toDateString(),
            'start_time' => '14:00',
            'end_time' => '16:00',
            'duration_hours' => 2,
            'payment_method' => 'cash_at_counter',
        ])->assertCreated();

        $booking = Booking::query()->latest('id')->firstOrFail();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/tickets')
            ->assertOk()
            ->assertJsonPath('data.data.0.booking.branch.name', 'PlayBook Buduran');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/transactions')
            ->assertOk()
            ->assertJsonPath('data.data.0.booking.branch.name', 'PlayBook Buduran');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/bookings/'.$booking->id.'/ticket')
            ->assertOk()
            ->assertJsonPath('data.booking.branch.id', $branch->id);
    }

    public function test_package_booking_picks_a_room_from_the_requested_branch(): void
    {
        $gedangan = $this->gedangan();
        $buduran = $this->buduran();
        $this->openHours($gedangan);
        $this->openHours($buduran);

        Room::factory()->create([
            'branch_id' => $gedangan->id, 'type' => 'VVIP', 'quantity' => 1,
        ]);
        $buduranRoom = Room::factory()->create([
            'branch_id' => $buduran->id, 'type' => 'VVIP', 'quantity' => 1,
        ]);

        $bundle = Bundle::factory()->create([
            'branch_id' => $buduran->id,
            'room_type' => 'VVIP',
            'price' => 150000,
            'duration_hours' => 2,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->user(), 'sanctum')->postJson('/api/v1/bookings', [
            'branch_id' => $buduran->id,
            'bundle_id' => $bundle->id,
            'booking_date' => now()->addDay()->toDateString(),
            'start_time' => '13:00',
            'payment_method' => 'cash_at_counter',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.branch.id', $buduran->id)
            ->assertJsonPath('data.room.id', $buduranRoom->id);
    }
}
