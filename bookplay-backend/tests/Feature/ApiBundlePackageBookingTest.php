<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\FnbItem;
use App\Models\OperatingHour;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiBundlePackageBookingTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create(['role' => 'user', 'status' => 'active']);
    }

    private function openAllWeek(): void
    {
        foreach (range(0, 6) as $day) {
            OperatingHour::factory()->create([
                'day_of_week' => $day,
                'open_time' => '10:00',
                'close_time' => '23:00',
                'is_open' => true,
            ]);
        }
    }

    private function bundle(string $type = 'VVIP', int $price = 193000, int $duration = 4): Bundle
    {
        $category = RoomCategory::factory()->create(['name' => $type]);
        $bundle = Bundle::factory()->create([
            'room_category_id' => $category->id,
            'room_type' => $type,
            'name' => 'Squad Feast',
            'included_description' => 'Paket lengkap untuk circle.',
            'price' => $price,
            'duration_hours' => $duration,
            'is_active' => true,
        ]);

        $drink = FnbItem::factory()->create(['name' => 'Coca-Cola', 'price' => 10000, 'is_available' => true]);
        $bundle->fnbItems()->attach($drink->id, ['quantity' => 2]);

        return $bundle;
    }

    public function test_bundle_payload_includes_contents_for_the_detail_page(): void
    {
        $bundle = $this->bundle();

        $response = $this->actingAs($this->user(), 'sanctum')->getJson('/api/v1/bundles');

        $response->assertOk()
            ->assertJsonPath('data.0.name', 'Squad Feast')
            ->assertJsonPath('data.0.included_description', 'Paket lengkap untuk circle.')
            ->assertJsonPath('data.0.duration_hours', 4)
            ->assertJsonPath('data.0.room_type', 'VVIP')
            ->assertJsonPath('data.0.fnb_items.0.name', 'Coca-Cola')
            ->assertJsonPath('data.0.fnb_items.0.pivot.quantity', 2);
    }

    public function test_booking_a_bundle_picks_the_room_and_ignores_room_rental_price(): void
    {
        $this->openAllWeek();
        $bundle = $this->bundle();
        $room = Room::factory()->create([
            'room_category_id' => $bundle->room_category_id,
            'type' => 'VVIP',
            'name' => 'VVIP 01',
            'price_per_hour' => 50000,
            'quantity' => 1,
            'status' => 'Available',
            'is_closed' => false,
        ]);
        $extra = FnbItem::factory()->create(['name' => 'Kentang goreng', 'price' => 15000, 'is_available' => true, 'quantity' => 10]);

        $response = $this->actingAs($this->user(), 'sanctum')->postJson('/api/v1/bookings', [
            'bundle_id' => $bundle->id,
            'booking_date' => now()->addDay()->toDateString(),
            'payment_method' => 'cash_at_counter',
            'items' => [['fnb_item_id' => $extra->id, 'quantity' => 2]],
        ]);

        $response->assertCreated();

        $data = $response->json('data');
        $this->assertSame($room->id, $data['room']['id']);
        $this->assertSame('10:00', substr((string) $data['start_time'], 0, 5));
        $this->assertSame('14:00', substr((string) $data['end_time'], 0, 5));
        $this->assertSame(4, $data['duration_hours']);
        $this->assertSame(193000, $data['bundle_price']);
        $this->assertSame(30000, $data['fnb_subtotal']);
        // Paket sudah termasuk room: tidak ada tambahan sewa room.
        $this->assertSame(223000, $data['total_amount']);
    }

    public function test_customer_chosen_start_time_is_used_for_the_package(): void
    {
        $this->openAllWeek();
        $bundle = $this->bundle();
        Room::factory()->create([
            'room_category_id' => $bundle->room_category_id,
            'type' => 'VVIP',
            'name' => 'VVIP 01',
            'price_per_hour' => 50000,
            'quantity' => 1,
            'status' => 'Available',
            'is_closed' => false,
        ]);

        $response = $this->actingAs($this->user(), 'sanctum')->postJson('/api/v1/bookings', [
            'bundle_id' => $bundle->id,
            'booking_date' => now()->addDay()->toDateString(),
            'start_time' => '18:00',
            'payment_method' => 'cash_at_counter',
        ]);

        $response->assertCreated();
        $this->assertSame('18:00', substr((string) $response->json('data.start_time'), 0, 5));
        $this->assertSame('22:00', substr((string) $response->json('data.end_time'), 0, 5));
        $this->assertSame(4, $response->json('data.duration_hours'));
    }

    public function test_start_time_outside_operating_hours_is_rejected(): void
    {
        $this->openAllWeek();
        $bundle = $this->bundle();
        Room::factory()->create([
            'room_category_id' => $bundle->room_category_id,
            'type' => 'VVIP',
            'name' => 'VVIP 01',
            'price_per_hour' => 50000,
            'quantity' => 1,
            'status' => 'Available',
            'is_closed' => false,
        ]);

        $this->actingAs($this->user(), 'sanctum')
            ->postJson('/api/v1/bookings', [
                'bundle_id' => $bundle->id,
                'booking_date' => now()->addDay()->toDateString(),
                'start_time' => '21:00',
                'payment_method' => 'cash_at_counter',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('start_time');
    }

    public function test_a_package_cannot_be_booked_when_its_rooms_are_full(): void
    {
        $this->openAllWeek();
        $bundle = $this->bundle();
        $room = Room::factory()->create([
            'room_category_id' => $bundle->room_category_id,
            'type' => 'VVIP',
            'name' => 'VVIP 01',
            'price_per_hour' => 50000,
            'quantity' => 1,
            'status' => 'Available',
            'is_closed' => false,
        ]);

        $payload = [
            'bundle_id' => $bundle->id,
            'booking_date' => now()->addDay()->toDateString(),
            'payment_method' => 'cash_at_counter',
        ];

        $user = $this->user();
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/bookings', $payload)->assertCreated();
        $this->assertDatabaseCount('bookings', 1);

        $this->actingAs($this->user(), 'sanctum')
            ->postJson('/api/v1/bookings', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('bundle_id');
    }
}
