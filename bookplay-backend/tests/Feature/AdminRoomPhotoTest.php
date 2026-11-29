<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\RoomPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminRoomPhotoTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'status' => 'active']);
    }

    public function test_admin_can_upload_photos_and_first_becomes_cover(): void
    {
        Storage::fake('public');
        $room = Room::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.rooms.photos.store', $room), [
                'photos' => [
                    UploadedFile::fake()->image('front.jpg', 1200, 800),
                    UploadedFile::fake()->image('desk.png', 1200, 800),
                ],
            ])
            ->assertRedirect();

        $photos = $room->photos()->get();
        $this->assertCount(2, $photos);
        $this->assertTrue($photos->first()->is_cover);
        $this->assertFalse($photos->last()->is_cover);

        foreach ($photos as $photo) {
            Storage::disk('public')->assertExists($photo->path);
            $this->assertStringStartsWith("rooms/{$room->id}/", $photo->path);
        }
    }

    public function test_admin_can_switch_cover_reorder_and_delete(): void
    {
        Storage::fake('public');
        $room = Room::factory()->create();

        $this->actingAs($this->admin())->post(route('admin.rooms.photos.store', $room), [
            'photos' => [
                UploadedFile::fake()->image('a.jpg'),
                UploadedFile::fake()->image('b.jpg'),
            ],
        ]);

        $photos = $room->photos()->reorder()->orderBy('sort_order')->get();
        $first = $photos[0];
        $second = $photos[1];

        $this->actingAs($this->admin())->post(route('admin.rooms.photos.cover', [$room, $second]))->assertRedirect();
        $this->assertTrue($second->fresh()->is_cover);
        $this->assertFalse($first->fresh()->is_cover);

        $this->actingAs($this->admin())
            ->post(route('admin.rooms.photos.move', [$room, $first]), ['direction' => 'down'])
            ->assertRedirect();
        $this->assertGreaterThan($second->fresh()->sort_order, $first->fresh()->sort_order, 'Moving down swaps the order with the next photo.');

        $path = $second->path;
        $this->actingAs($this->admin())
            ->delete(route('admin.rooms.photos.destroy', [$room, $second]))
            ->assertRedirect();

        Storage::disk('public')->assertMissing($path);
        $this->assertTrue($first->fresh()->is_cover, 'Cover falls back to the remaining photo.');
    }

    public function test_room_photo_limit_is_enforced(): void
    {
        Storage::fake('public');
        $room = Room::factory()->create();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.rooms.photos.store', $room), [
            'photos' => collect(range(1, 8))->map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg"))->all(),
        ]);

        $this->assertCount(8, $room->photos()->get());

        $this->actingAs($admin)
            ->post(route('admin.rooms.photos.store', $room), ['photos' => [UploadedFile::fake()->image('extra.jpg')]])
            ->assertSessionHas('error');

        $this->assertCount(8, $room->photos()->get());
    }

    public function test_room_api_exposes_photos_and_cover_url(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $room = Room::factory()->create(['status' => 'Available', 'is_closed' => false, 'quantity' => 1]);

        $this->actingAs($admin)->post(route('admin.rooms.photos.store', $room), [
            'photos' => [UploadedFile::fake()->image('cover.jpg')],
        ]);

        $this->getJson('/api/v1/rooms')
            ->assertOk()
            ->assertJsonPath('data.data.0.id', $room->id)
            ->assertJsonCount(1, 'data.data.0.photos')
            ->assertJsonPath('data.data.0.photos.0.is_cover', true);

        $this->assertNotNull($room->fresh()->coverUrl());
    }

    public function test_regular_user_cannot_upload_room_photos(): void
    {
        Storage::fake('public');
        $room = Room::factory()->create();
        $user = User::factory()->create(['role' => 'user', 'status' => 'active']);

        $this->actingAs($user)
            ->post(route('admin.rooms.photos.store', $room), ['photos' => [UploadedFile::fake()->image('x.jpg')]])
            ->assertForbidden();

        $this->assertSame(0, RoomPhoto::query()->count());
    }
}
