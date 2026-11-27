<?php

namespace Tests\Feature;

use App\Models\FnbCategory;
use App\Models\FnbItem;
use App\Models\OperatingHour;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;
use Tests\TestCase;

class CatalogStockTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create(['role' => 'user', 'status' => 'active']);
    }

    private function openVenue(): void
    {
        OperatingHour::create([
            'day_of_week' => now()->dayOfWeek,
            'open_time' => '10:00',
            'close_time' => '22:00',
            'is_open' => true,
        ]);
        OperatingHour::create([
            'day_of_week' => now()->addDay()->dayOfWeek,
            'open_time' => '10:00',
            'close_time' => '22:00',
            'is_open' => true,
        ]);
    }

    private function room(int $quantity): Room
    {
        return Room::create([
            'name' => 'Stock Room '.$quantity,
            'type' => 'Standard',
            'price_per_hour' => 50000,
            'quantity' => $quantity,
            'status' => 'Available',
            'is_closed' => false,
        ]);
    }

    private function item(int $quantity): FnbItem
    {
        $category = FnbCategory::firstOrCreate(['name' => 'Snacks'], ['is_active' => true]);

        return FnbItem::create([
            'fnb_category_id' => $category->id,
            'name' => 'Fries',
            'price' => 15000,
            'quantity' => $quantity,
            'is_available' => true,
        ]);
    }

    private function payload(Room $room, array $items = []): array
    {
        return [
            'room_id' => $room->id,
            'booking_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'duration_hours' => 2,
            'payment_method' => 'cash',
            'items' => $items,
        ];
    }

    public function test_room_with_zero_quantity_cannot_be_booked(): void
    {
        $this->openVenue();
        $room = $this->room(0);

        $this->actingAs($this->user(), 'sanctum')
            ->postJson('/api/v1/bookings', $this->payload($room))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('room_id');
    }

    public function test_room_quantity_caps_parallel_bookings(): void
    {
        $this->openVenue();
        $room = $this->room(2);

        $this->actingAs($this->user(), 'sanctum')->postJson('/api/v1/bookings', $this->payload($room))->assertCreated();
        $this->actingAs($this->user(), 'sanctum')->postJson('/api/v1/bookings', $this->payload($room))->assertCreated();
        $this->actingAs($this->user(), 'sanctum')
            ->postJson('/api/v1/bookings', $this->payload($room))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('room_id');
    }

    public function test_item_stock_limits_order_quantity(): void
    {
        $this->openVenue();
        $room = $this->room(1);
        $item = $this->item(2);
        $user = $this->user();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/bookings', $this->payload($room, [['fnb_item_id' => $item->id, 'quantity' => 3]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.'.$item->id);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/bookings', $this->payload($room, [['fnb_item_id' => $item->id, 'quantity' => 2]]))
            ->assertCreated();

        $this->assertSame(0, $item->fresh()->quantity);
    }

    public function test_sold_out_item_is_hidden_from_the_menu(): void
    {
        $soldOut = $this->item(0);
        $available = $this->item(4);

        $this->actingAs($this->user(), 'sanctum')
            ->getJson('/api/v1/fnb/categories')
            ->assertOk()
            ->assertJsonCount(1, 'data.0.items')
            ->assertJsonPath('data.0.items.0.id', $available->id);
    }

    public function test_cancelling_a_booking_restores_item_stock(): void
    {
        $this->openVenue();
        $room = $this->room(1);
        $item = $this->item(5);
        $user = $this->user();

        $booking = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/bookings', $this->payload($room, [['fnb_item_id' => $item->id, 'quantity' => 2]]))
            ->assertCreated()
            ->json('data.id');

        $this->assertSame(3, $item->fresh()->quantity);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/bookings/'.$booking.'/cancel')
            ->assertOk();

        $this->assertSame(5, $item->fresh()->quantity);
    }

    public function test_operating_hour_save_button_is_disabled_until_a_field_changes(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        OperatingHour::create([
            'day_of_week' => 1,
            'open_time' => '10:00',
            'close_time' => '22:00',
            'is_open' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.operating-hours.index'))
            ->assertOk()
            ->assertSee('data-hours-form', false)
            ->assertSee('data-hours-save', false)
            ->assertSee('button.disabled = snapshot()', false);
    }

    public function test_room_and_item_quantity_is_editable_from_the_admin_panel(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $room = $this->room(1);
        $item = $this->item(1);

        $this->actingAs($admin)->get(route('admin.rooms.edit', $room))
            ->assertOk()
            ->assertSee('Jumlah tersedia');

        $this->actingAs($admin)->put(route('admin.rooms.update', $room), [
            'name' => $room->name,
            'type' => 'Standard',
            'price_per_hour' => 50000,
            'quantity' => 7,
            'status' => 'Available',
        ])->assertRedirect();

        $this->assertSame(7, $room->fresh()->quantity);

        $this->actingAs($admin)->get(route('admin.fnb.items.edit', $item))
            ->assertOk()
            ->assertSee('Stok');

        $this->actingAs($admin)->put(route('admin.fnb.items.update', $item), [
            'fnb_category_id' => $item->fnb_category_id,
            'name' => $item->name,
            'price' => $item->price,
            'quantity' => 12,
            'is_available' => 1,
        ])->assertRedirect();

        $this->assertSame(12, $item->fresh()->quantity);
    }
}