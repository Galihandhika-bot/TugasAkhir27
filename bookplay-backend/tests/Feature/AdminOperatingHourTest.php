<?php

namespace Tests\Feature;

use App\Models\OperatingHour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminOperatingHourTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.operating-hours.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_active_admin_can_view_and_update_operating_hours(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $hour = OperatingHour::create([
            'day_of_week' => 1,
            'open_time' => '10:00',
            'close_time' => '22:00',
            'is_open' => true,
        ]);

        $this->actingAs($admin)->get(route('admin.operating-hours.index'))->assertOk();
        $this->actingAs($admin)
            ->patch(route('admin.operating-hours.update', $hour), [
                'day_of_week' => 1,
                'open_time' => '11:00',
                'close_time' => '23:00',
                'is_open' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('operating_hours', ['id' => $hour->id, 'open_time' => '11:00']);
    }

    public function test_open_day_requires_both_times(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $hour = OperatingHour::create(['day_of_week' => 2, 'is_open' => true]);

        $this->actingAs($admin)
            ->from(route('admin.operating-hours.index'))
            ->patch(route('admin.operating-hours.update', $hour), [
                'day_of_week' => 2,
                'is_open' => '1',
            ])
            ->assertSessionHasErrors('open_time');
    }

    public function test_regular_user_is_forbidden(): void
    {
        $user = User::factory()->create(['role' => 'user', 'status' => 'active']);

        $this->actingAs($user)->get(route('admin.operating-hours.index'))->assertForbidden();
    }

    public function test_close_time_must_be_later_and_duplicate_days_are_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $hour = OperatingHour::create([
            'day_of_week' => 1,
            'open_time' => '10:00',
            'close_time' => '22:00',
            'is_open' => true,
        ]);
        OperatingHour::create([
            'day_of_week' => 2,
            'open_time' => '10:00',
            'close_time' => '22:00',
            'is_open' => true,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.operating-hours.index'))
            ->patch(route('admin.operating-hours.update', $hour), [
                'day_of_week' => 2,
                'open_time' => '22:00',
                'close_time' => '02:00',
                'is_open' => '1',
            ])
            ->assertSessionHasErrors(['day_of_week', 'close_time']);
    }

    public function test_closed_day_does_not_require_times(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $hour = OperatingHour::create(['day_of_week' => 3, 'is_open' => true]);

        $this->actingAs($admin)
            ->patch(route('admin.operating-hours.update', $hour), [
                'day_of_week' => 3,
                'is_open' => '0',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('operating_hours', [
            'id' => $hour->id,
            'is_open' => 0,
            'open_time' => null,
            'close_time' => null,
        ]);
    }

    public function test_operating_hours_api_uses_the_same_database_records(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'user', 'status' => 'active']));
        $hour = OperatingHour::create([
            'day_of_week' => 4,
            'open_time' => '09:00',
            'close_time' => '23:00',
            'is_open' => true,
        ]);

        $this->getJson('/api/v1/operating-hours')
            ->assertOk()
            ->assertJsonPath('data.0.id', $hour->id)
            ->assertJsonPath('data.0.day_of_week', 4)
            ->assertJsonPath('data.0.day_name', 'Thursday')
            ->assertJsonPath('data.0.open_time', '09:00');
    }

    public function test_admin_can_add_a_missing_day(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        OperatingHour::create(['day_of_week' => 0, 'open_time' => '10:00', 'close_time' => '22:00', 'is_open' => true]);

        $this->actingAs($admin)->get(route('admin.operating-hours.index'))
            ->assertOk()
            ->assertSee('Tambah hari')
            ->assertSee('Saturday');

        $this->actingAs($admin)
            ->post(route('admin.operating-hours.store'), [
                'day_of_week' => 6,
                'open_time' => '11:00',
                'close_time' => '23:00',
                'is_open' => '1',
            ])
            ->assertRedirect(route('admin.operating-hours.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('operating_hours', [
            'day_of_week' => 6,
            'open_time' => '11:00',
            'close_time' => '23:00',
            'is_open' => 1,
        ]);
    }

    public function test_admin_can_delete_an_existing_day(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $hour = OperatingHour::create(['day_of_week' => 5, 'open_time' => '10:00', 'close_time' => '22:00', 'is_open' => true]);

        $this->actingAs($admin)
            ->delete(route('admin.operating-hours.destroy', $hour))
            ->assertRedirect(route('admin.operating-hours.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('operating_hours', ['id' => $hour->id]);
        $this->actingAs($admin)->get(route('admin.operating-hours.index'))
            ->assertOk()
            ->assertSee('Friday');
    }

    public function test_duplicate_day_is_rejected_when_adding(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        OperatingHour::create(['day_of_week' => 2, 'open_time' => '10:00', 'close_time' => '22:00', 'is_open' => true]);

        $this->actingAs($admin)
            ->from(route('admin.operating-hours.index'))
            ->post(route('admin.operating-hours.store'), [
                'day_of_week' => 2,
                'open_time' => '10:00',
                'close_time' => '22:00',
                'is_open' => '1',
            ])
            ->assertSessionHasErrors('day_of_week');
    }

    public function test_regular_user_cannot_add_or_delete_operating_hours(): void
    {
        $user = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $hour = OperatingHour::create(['day_of_week' => 1, 'open_time' => '10:00', 'close_time' => '22:00', 'is_open' => true]);

        $this->actingAs($user)->post(route('admin.operating-hours.store'), [
            'day_of_week' => 3,
            'is_open' => '0',
        ])->assertForbidden();

        $this->actingAs($user)->delete(route('admin.operating-hours.destroy', $hour))->assertForbidden();

        $this->assertDatabaseCount('operating_hours', 1);
    }
}
