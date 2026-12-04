<?php

namespace Tests\Feature\Api;

use App\Models\Branch;
use App\Models\Room;
use App\Models\RoomPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Foto room dari aplikasi mobile.
 *
 * Kontrak: docs/api-admin.md bagian 7. Upload memakai RoomPhotoUploader yang
 * sama dengan web; cover/urutan/hapus memakai RoomPhotoActions.
 */
class AdminRoomPhotoApiTest extends TestCase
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

    private function token(User $user, ?int $branchId = null): string
    {
        $token = $user->createToken('admin-mobile', ['admin'], now()->addDays(30));

        DB::table('personal_access_tokens')
            ->where('id', $token->accessToken->id)
            ->update(['branch_id' => $branchId]);

        return $token->plainTextToken;
    }

    /** @param array<string, mixed> $attributes */
    private function admin(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'admin.photo@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => $this->gedangan->id,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ], $attributes));
    }

    private function room(Branch $branch, string $name = 'Room Foto'): Room
    {
        return Room::factory()->create([
            'name' => $name, 'quantity' => 2, 'status' => 'Available', 'branch_id' => $branch->id,
        ]);
    }

    private function asAdmin(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_upload_stores_photos_and_first_becomes_cover(): void
    {
        Storage::fake('public');

        $room = $this->room($this->gedangan);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $response = $this->asAdmin($token)
            ->postJson('/api/v1/admin/rooms/'.$room->id.'/photos', [
                'photos' => [
                    UploadedFile::fake()->image('depan.jpg', 1200, 800),
                    UploadedFile::fake()->image('meja.png', 1200, 800),
                ],
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.uploaded', 2);

        $photos = $response->json('data.photos');
        $this->assertCount(2, $photos);
        $this->assertTrue($photos[0]['is_cover']);
        $this->assertFalse($photos[1]['is_cover']);
        $this->assertNotNull($response->json('data.cover_url'));

        foreach ($room->photos()->get() as $photo) {
            Storage::disk('public')->assertExists($photo->path);
            $this->assertStringStartsWith("rooms/{$room->id}/", $photo->path);
        }
    }

    public function test_upload_rejects_non_image_and_empty_payload(): void
    {
        Storage::fake('public');

        $room = $this->room($this->gedangan);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/rooms/'.$room->id.'/photos', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('photos');

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/rooms/'.$room->id.'/photos', [
                'photos' => [UploadedFile::fake()->create('catatan.pdf', 100, 'application/pdf')],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('photos.0');

        $this->assertSame(0, $room->photos()->count());
    }

    public function test_cover_move_and_delete_are_applied(): void
    {
        Storage::fake('public');

        $room = $this->room($this->gedangan);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)->postJson('/api/v1/admin/rooms/'.$room->id.'/photos', [
            'photos' => [
                UploadedFile::fake()->image('a.jpg'),
                UploadedFile::fake()->image('b.jpg'),
            ],
        ])->assertStatus(201);

        $photos = $room->photos()->reorder()->orderBy('sort_order')->get();
        $first = $photos[0];
        $second = $photos[1];

        // Cover pindah ke foto kedua.
        $this->asAdmin($token)
            ->postJson("/api/v1/admin/rooms/{$room->id}/photos/{$second->id}/cover")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue($second->fresh()->is_cover);
        $this->assertFalse($first->fresh()->is_cover);

        // Geser foto kedua ke atas.
        $this->asAdmin($token)
            ->postJson("/api/v1/admin/rooms/{$room->id}/photos/{$second->id}/move", ['direction' => 'up'])
            ->assertOk()
            ->assertJsonPath('data.moved', true);

        $ordered = $room->photos()->reorder()->orderBy('sort_order')->get();
        $this->assertSame($second->id, $ordered[0]->id);

        // Hapus foto cover: cover pindah ke foto yang tersisa.
        $this->asAdmin($token)
            ->deleteJson("/api/v1/admin/rooms/{$room->id}/photos/{$second->id}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('room_photos', ['id' => $second->id]);
        $this->assertTrue($first->fresh()->is_cover);
        Storage::disk('public')->assertMissing($second->path);
    }

    public function test_move_requires_a_valid_direction(): void
    {
        Storage::fake('public');

        $room = $this->room($this->gedangan);
        $photo = RoomPhoto::create([
            'room_id' => $room->id, 'path' => "rooms/{$room->id}/x.jpg",
            'disk' => 'public', 'sort_order' => 0, 'is_cover' => true,
        ]);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson("/api/v1/admin/rooms/{$room->id}/photos/{$photo->id}/move", ['direction' => 'left'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('direction');
    }

    public function test_admin_cannot_touch_photos_of_other_branch(): void
    {
        Storage::fake('public');

        $room = $this->room($this->sedati, 'Room Sedati');
        $photo = RoomPhoto::create([
            'room_id' => $room->id, 'path' => "rooms/{$room->id}/y.jpg",
            'disk' => 'public', 'sort_order' => 0, 'is_cover' => true,
        ]);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/rooms/'.$room->id.'/photos', [
                'photos' => [UploadedFile::fake()->image('x.jpg')],
            ])
            ->assertStatus(403);

        $this->asAdmin($token)
            ->postJson("/api/v1/admin/rooms/{$room->id}/photos/{$photo->id}/cover")
            ->assertStatus(403);

        $this->asAdmin($token)
            ->deleteJson("/api/v1/admin/rooms/{$room->id}/photos/{$photo->id}")
            ->assertStatus(403);

        $this->assertDatabaseHas('room_photos', ['id' => $photo->id]);
    }

    public function test_photo_of_another_room_is_rejected(): void
    {
        Storage::fake('public');

        $roomA = $this->room($this->gedangan, 'Room A');
        $roomB = $this->room($this->gedangan, 'Room B');
        $photoOfB = RoomPhoto::create([
            'room_id' => $roomB->id, 'path' => "rooms/{$roomB->id}/z.jpg",
            'disk' => 'public', 'sort_order' => 0, 'is_cover' => true,
        ]);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson("/api/v1/admin/rooms/{$roomA->id}/photos/{$photoOfB->id}/cover")
            ->assertStatus(404);
    }

    public function test_customer_and_guest_cannot_upload_photos(): void
    {
        Storage::fake('public');

        $room = $this->room($this->gedangan);
        $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $token = $this->token($customer, null);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/rooms/'.$room->id.'/photos', [
                'photos' => [UploadedFile::fake()->image('x.jpg')],
            ])
            ->assertStatus(403);
    }

    public function test_guest_cannot_upload_photos(): void
    {
        $this->app['auth']->forgetGuards();

        $this->postJson('/api/v1/admin/rooms/1/photos', [])->assertStatus(401);
    }
}
