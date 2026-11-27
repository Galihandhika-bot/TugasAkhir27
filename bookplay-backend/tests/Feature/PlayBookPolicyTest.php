<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\Booking;
use App\Models\FnbCategory;
use App\Models\FnbItem;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PlayBookPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_users_are_denied_by_domain_policies(): void
    {
        $user = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $room = Room::factory()->create();
        $category = FnbCategory::factory()->create();
        $item = FnbItem::factory()->for($category, 'category')->create();
        $bundle = Bundle::factory()->create();
        $booking = Booking::factory()->create();

        $this->assertFalse(Gate::forUser($user)->allows('viewAny', Room::class));
        $this->assertFalse(Gate::forUser($user)->allows('update', $room));
        $this->assertFalse(Gate::forUser($user)->allows('delete', $category));
        $this->assertFalse(Gate::forUser($user)->allows('delete', $item));
        $this->assertFalse(Gate::forUser($user)->allows('delete', $bundle));
        $this->assertFalse(Gate::forUser($user)->allows('view', $booking));
    }

    public function test_admin_policy_allows_safe_delete_and_denies_related_delete(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $safeRoom = Room::factory()->create();
        $usedRoom = Room::factory()->create();
        Booking::factory()->for($usedRoom)->create();
        $category = FnbCategory::factory()->create();
        FnbItem::factory()->for($category, 'category')->create();

        $this->assertTrue(Gate::forUser($admin)->allows('delete', $safeRoom));
        $this->assertTrue(Gate::forUser($admin)->allows('delete', $usedRoom));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $category));
    }
}
