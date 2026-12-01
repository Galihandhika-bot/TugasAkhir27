<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegisterNameValidationTest extends TestCase
{
    use RefreshDatabase;

    private function register(string $name)
    {
        Mail::fake();

        return $this->postJson('/api/v1/auth/register', [
            'name' => $name,
            'email' => 'nama.'.uniqid().'@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
    }

    public function test_name_with_numbers_is_rejected(): void
    {
        $this->register('Galih123')
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }

    public function test_name_with_symbols_is_rejected(): void
    {
        $this->register('Galih @ndhika!')
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }

    public function test_name_with_only_letters_and_spaces_is_accepted(): void
    {
        $this->register('Galih Andhika')
            ->assertCreated();
    }
}
