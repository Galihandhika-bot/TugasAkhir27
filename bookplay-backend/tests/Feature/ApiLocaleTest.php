<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_failure_message_is_indonesian(): void
    {
        User::factory()->create([
            'email' => 'pemain@playbook.test',
            'password' => Hash::make('sandi-benar-123'),
            'role' => 'user',
            'status' => 'active',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'pemain@playbook.test',
            'password' => 'sandi-salah-123',
        ]);

        $response->assertStatus(422);
        $this->assertStringContainsString('Email atau kata sandi salah.', $response->json('message'));
    }

    public function test_validation_message_is_indonesian(): void
    {
        $response = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'bukan-email']);

        $response->assertStatus(422);
        $this->assertStringContainsString('Format email tidak valid.', $response->json('message'));
    }

    public function test_booking_validation_message_is_indonesian(): void
    {
        $user = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/bookings', []);

        $response->assertStatus(422);
        $message = (string) $response->json('message');
        $this->assertStringContainsString('wajib diisi', $message);
        $this->assertStringNotContainsString('required', $message);
    }
}
