<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRoomUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_branch_admin_can_edit_room(): void
    {
        $branch = Branch::query()->where('code', 'PSB-BDR')->firstOrFail();
        $admin = User::factory()->create([
            'role' => 'admin', 'status' => 'active', 'branch_id' => $branch->id,
        ]);
        $category = RoomCategory::factory()->create(['name' => 'REGULAR']);
        $room = Room::factory()->create([
            'branch_id' => $branch->id,
            'room_category_id' => $category->id,
            'type' => $category->name,
            'name' => 'Room Lama',
            'price_per_hour' => 10000,
            'quantity' => 2,
            'status' => 'Available',
        ]);

        $edit = $this->actingAs($admin)
            ->get(route('admin.rooms.edit', $room))
            ->assertOk();

        // Panel foto tidak boleh berisi <form> bersarang di dalam form edit room,
        // karena itu membuat tombol Simpan perubahan tidak berfungsi.
        $html = $edit->getContent();
        $sectionStart = strpos($html, 'id="room-media"');
        $this->assertNotFalse($sectionStart);
        $section = substr($html, $sectionStart, strpos($html, '</section>', $sectionStart) - $sectionStart);
        $this->assertStringNotContainsString('<form', $section);
        $this->assertStringContainsString('Simpan perubahan', $html);

        // Form utama (edit room) harus utuh sampai tombol simpan: tidak ada form lain
        // di dalamnya, termasuk form hapus room.
        $mainStart = strpos($html, 'enctype="multipart/form-data"');
        $mainEnd = strpos($html, '</form>', $mainStart);
        $mainForm = substr($html, $mainStart, $mainEnd - $mainStart);
        $this->assertStringContainsString('Simpan perubahan', $mainForm);
        $this->assertStringNotContainsString('<form', $mainForm);

        $this->actingAs($admin)
            ->put(route('admin.rooms.update', $room), [
                'name' => 'Room Baru',
                'room_category_id' => $category->id,
                'price_per_hour' => 15000,
                'quantity' => 3,
                'status' => 'Available',
            ])
            ->assertRedirect(route('admin.rooms.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Room Baru', $room->fresh()->name);
        $this->assertSame(15000, $room->fresh()->price_per_hour);
    }
}
