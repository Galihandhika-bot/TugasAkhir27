<?php

namespace Tests\Feature;

use App\Mail\OtpCodeMail;
use App\Models\Bundle;
use App\Models\FnbCategory;
use App\Models\OperatingHour;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EndToEndIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_catalog_mobile_booking_and_payment_flow_share_database(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $this->actingAs($admin)->post(route('admin.rooms.store'), [
            'name' => 'E2E Room',
            'type' => 'Standard',
            'price_per_hour' => 50000,
            'quantity' => 2,
            'status' => 'Available',
            'is_closed' => 0,
        ])->assertRedirect();
        $room = \App\Models\Room::where('name', 'E2E Room')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.fnb.categories.store'), [
            'name' => 'E2E Snacks',
            'is_active' => 1,
        ])->assertRedirect();
        $category = FnbCategory::where('name', 'E2E Snacks')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.fnb.items.store'), [
            'category_id' => $category->id,
            'name' => 'E2E Fries',
            'price' => 15000,
            'quantity' => 10,
            'is_available' => 1,
        ])->assertRedirect();
        $item = \App\Models\FnbItem::where('name', 'E2E Fries')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.bundles.store'), [
            'name' => 'E2E Bundle',
            'included_description' => 'Room and fries',
            'price' => 25000,
            'room_type' => 'Standard',
            'duration_hours' => 1,
            'is_active' => 1,
        ])->assertRedirect();
        $bundle = Bundle::where('name', 'E2E Bundle')->firstOrFail();

        $date = Carbon::tomorrow();
        OperatingHour::create([
            'day_of_week' => $date->dayOfWeek,
            'open_time' => '09:00',
            'close_time' => '23:00',
            'is_open' => true,
        ]);

        $user = User::factory()->create(['email' => 'mobile-e2e@example.test']);

        // Login dua langkah: kata sandi lalu kode OTP dari email.
        Mail::fake();
        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->assertJsonMissingPath('data.token');

        $code = '';
        Mail::assertSent(OtpCodeMail::class, function (OtpCodeMail $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });

        $token = $this->postJson('/api/v1/auth/verify-otp', [
            'email' => $user->email,
            'code' => $code,
        ])->assertOk()->json('data.token');

        $this->withToken($token)->getJson('/api/v1/rooms')
            ->assertOk()->assertJsonPath('data.data.0.name', 'E2E Room');
        $this->withToken($token)->getJson('/api/v1/fnb/categories')
            ->assertOk()->assertJsonPath('data.0.items.0.name', 'E2E Fries');
        $this->withToken($token)->getJson('/api/v1/bundles')
            ->assertOk()->assertJsonPath('data.0.name', 'E2E Bundle');

        $booking = $this->withToken($token)->postJson('/api/v1/bookings', [
            'room_id' => $room->id,
            'booking_date' => $date->format('Y-m-d'),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_hours' => 1,
            'payment_method' => 'cash_at_counter',
            'bundle_id' => $bundle->id,
            'items' => [['fnb_item_id' => $item->id, 'quantity' => 1]],
        ])->assertCreated()->assertJsonPath('data.items.0.item_name', 'E2E Fries')->json('data');

        $this->actingAs($admin)->get(route('admin.bookings.index', ['search' => $booking['booking_code']]))
            ->assertOk()->assertSee($booking['booking_code']);
        $bookingModel = \App\Models\Booking::whereKey($booking['id'])->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.bookings.payment', $bookingModel), [
            'payment_status' => 'paid',
            'payment_method' => 'cash_at_counter',
        ])->assertRedirect();

        $this->withToken($token)->getJson('/api/v1/bookings')
            ->assertOk()->assertJsonPath('data.data.0.transaction.payment_status', 'paid');

        $this->withToken($token)->postJson('/api/v1/bookings/'.$booking['id'].'/cancel')
            ->assertOk()->assertJsonPath('data.status', 'cancelled');
    }

    public function test_api_auth_and_not_found_responses_are_explicit(): void
    {
        $this->getJson('/api/v1/bookings')->assertUnauthorized();
        $this->postJson('/api/v1/bookings/999999/cancel')->assertUnauthorized();
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/bookings/999999/cancel')->assertNotFound();
        $this->postJson('/api/v1/auth/register', ['name' => 'Bad', 'email' => 'bad', 'password' => 'short'])
            ->assertUnprocessable();
    }
}
