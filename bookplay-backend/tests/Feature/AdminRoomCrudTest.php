<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRoomCrudTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'status' => 'active']);
    }

    public function test_admin_can_list_search_and_filter_rooms(): void
    {
        $admin = $this->admin();
        Room::factory()->create(['name' => 'Alpha Studio', 'type' => 'Standard', 'status' => 'Available']);
        Room::factory()->create(['name' => 'Beta Hall', 'type' => 'VIP', 'status' => 'Maintenance']);

        $this->actingAs($admin)->get(route('admin.rooms.index', ['search' => 'Alpha', 'status' => 'Available']))
            ->assertOk()
            ->assertSee('Alpha Studio')
            ->assertDontSee('Beta Hall');
    }

    public function test_admin_can_create_update_and_deactivate_room_with_api_visibility(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.rooms.store'), [
            'name' => 'New Studio',
            'type' => 'Standard',
            'price_per_hour' => 75000,
            'quantity' => 2,
            'status' => 'Available',
        ])->assertRedirect(route('admin.rooms.index'));

        $room = Room::where('name', 'New Studio')->firstOrFail();
        $this->assertDatabaseHas('rooms', ['id' => $room->id, 'quantity' => 2, 'is_closed' => 0]);

        $this->actingAs($admin)->put(route('admin.rooms.update', $room), [
            'name' => 'Updated Studio',
            'type' => 'VIP',
            'price_per_hour' => 90000,
            'quantity' => 3,
            'status' => 'Maintenance',
            'is_closed' => '1',
        ])->assertRedirect(route('admin.rooms.index'));

        $this->assertDatabaseHas('rooms', ['id' => $room->id, 'name' => 'Updated Studio', 'quantity' => 3, 'status' => 'Maintenance', 'is_closed' => 1]);
        $this->actingAs($admin)->put(route('admin.rooms.update', $room), [
            'name' => 'Updated Studio',
            'type' => 'VIP',
            'price_per_hour' => 90000,
            'quantity' => 1,
            'status' => 'Available',
        ])->assertRedirect();
        $this->actingAs(User::factory()->create(), 'sanctum')->getJson('/api/v1/rooms')->assertOk()->assertJsonFragment(['name' => 'Updated Studio']);
    }

    public function test_room_validation_rejects_missing_and_negative_values(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.rooms.store'), [
            'name' => '',
            'type' => '',
            'price_per_hour' => -1,
        ])->assertSessionHasErrors(['name', 'type', 'price_per_hour', 'status']);
    }

    public function test_regular_user_cannot_access_room_admin(): void
    {
        $user = User::factory()->create(['role' => 'user', 'status' => 'active']);

        $this->actingAs($user)->get(route('admin.rooms.index'))->assertForbidden();
    }

    public function test_used_room_is_deactivated_instead_of_deleted(): void
    {
        $admin = $this->admin();
        $room = Room::factory()->create();
        Booking::factory()->for($room)->create();

        $this->actingAs($admin)->delete(route('admin.rooms.destroy', $room))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('rooms', ['id' => $room->id, 'status' => 'Unavailable', 'is_closed' => 1]);
    }

    public function test_unused_room_can_be_deleted(): void
    {
        $admin = $this->admin();
        $room = Room::factory()->create();

        $this->actingAs($admin)->delete(route('admin.rooms.destroy', $room))
            ->assertRedirect(route('admin.rooms.index'));

        $this->assertDatabaseMissing('rooms', ['id' => $room->id]);
    }
}
