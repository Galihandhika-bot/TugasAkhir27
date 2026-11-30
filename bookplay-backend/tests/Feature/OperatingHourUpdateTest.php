<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\OperatingHour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperatingHourUpdateTest extends TestCase
{
    use RefreshDatabase;

    private Branch $gedangan;

    private Branch $buduran;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gedangan = Branch::query()->where('code', 'PSB-GDG')->firstOrFail();
        $this->buduran = Branch::query()->where('code', 'PSB-BDR')->firstOrFail();

        foreach ([$this->gedangan, $this->buduran] as $branch) {
            for ($day = 0; $day <= 6; $day++) {
                OperatingHour::create([
                    'branch_id' => $branch->id,
                    'day_of_week' => $day,
                    'open_time' => '10:00',
                    'close_time' => '22:00',
                    'is_open' => true,
                ]);
            }
        }
    }

    private function admin(Branch $branch): User
    {
        return User::factory()->create([
            'role' => 'admin', 'status' => 'active', 'branch_id' => $branch->id,
        ]);
    }

    public function test_buduran_admin_can_update_hours_even_though_gedangan_has_same_day(): void
    {
        $hour = OperatingHour::query()
            ->where('branch_id', $this->buduran->id)
            ->where('day_of_week', 1)
            ->firstOrFail();

        $this->actingAs($this->admin($this->buduran))
            ->patch(route('admin.operating-hours.update', $hour), [
                'day_of_week' => 1,
                'open_time' => '12:00',
                'close_time' => '23:00',
                'is_open' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('12:00', substr((string) $hour->fresh()->open_time, 0, 5));
        $this->assertSame('23:00', substr((string) $hour->fresh()->close_time, 0, 5));

        $gedangan = OperatingHour::query()
            ->where('branch_id', $this->gedangan->id)
            ->where('day_of_week', 1)
            ->firstOrFail();
        $this->assertSame('10:00', substr((string) $gedangan->open_time, 0, 5));
    }

    public function test_buduran_admin_can_add_a_missing_day(): void
    {
        OperatingHour::query()
            ->where('branch_id', $this->buduran->id)
            ->where('day_of_week', 3)
            ->delete();

        $this->actingAs($this->admin($this->buduran))
            ->post(route('admin.operating-hours.store'), [
                'day_of_week' => 3,
                'open_time' => '11:00',
                'close_time' => '21:00',
                'is_open' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('operating_hours', [
            'branch_id' => $this->buduran->id,
            'day_of_week' => 3,
            'is_open' => true,
        ]);
    }
}
