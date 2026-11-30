<?php

namespace Tests\Feature;

use App\Mail\BranchNotificationMail;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Room;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BranchEmailTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::create([
            'code' => 'PSB-MAIL', 'name' => 'PlayBook Buduran', 'city' => 'Sidoarjo', 'is_active' => true,
        ]);
    }

    private function superAdmin(): User
    {
        return User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'branch_id' => null]);
    }

    public function test_branch_email_can_be_saved(): void
    {
        $this->actingAs($this->superAdmin())
            ->put(route('admin.branches.update', $this->branch), [
                'code' => $this->branch->code,
                'name' => $this->branch->name,
                'email' => 'galihbudi202@gmail.com',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.branches.index'));

        $this->assertSame('galihbudi202@gmail.com', $this->branch->fresh()->email);
    }

    public function test_test_email_is_sent_to_branch_address(): void
    {
        Mail::fake();
        $this->branch->update(['email' => 'galihbudi202@gmail.com']);

        $this->actingAs($this->superAdmin())
            ->post(route('admin.branches.test-email', $this->branch))
            ->assertRedirect();

        Mail::assertSent(BranchNotificationMail::class, function (BranchNotificationMail $mail) {
            return $mail->hasTo('galihbudi202@gmail.com');
        });
    }

    public function test_paid_transaction_notifies_branch_email(): void
    {
        Mail::fake();
        $this->branch->update(['email' => 'galihbudi202@gmail.com']);

        $admin = User::factory()->create([
            'role' => 'admin', 'status' => 'active', 'branch_id' => $this->branch->id,
        ]);
        $customer = User::factory()->create(['role' => 'user']);
        $room = Room::factory()->create([
            'quantity' => 5, 'status' => 'Available', 'branch_id' => $this->branch->id,
        ]);
        $booking = Booking::factory()->for($customer)->for($room)->create([
            'status' => 'pending',
            'booking_code' => 'BK-MAIL-1',
            'branch_id' => $this->branch->id,
            'booking_date' => now()->toDateString(),
            'start_time' => '19:00',
            'end_time' => '21:00',
            'duration_hours' => 2,
            'total_amount' => 50000,
        ]);
        $transaction = Transaction::factory()->for($booking)->create([
            'payment_status' => 'pending',
            'payment_method' => 'cash_at_counter',
            'paid_at' => null,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.transactions.status', $transaction), [
                'payment_status' => 'paid',
                'payment_method' => 'cash_at_counter',
            ])
            ->assertRedirect();

        Mail::assertSent(BranchNotificationMail::class, function (BranchNotificationMail $mail) {
            return $mail->hasTo('galihbudi202@gmail.com');
        });
    }
}
