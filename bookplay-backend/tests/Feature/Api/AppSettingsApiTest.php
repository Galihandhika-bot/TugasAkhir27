<?php

namespace Tests\Feature\Api;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppSettingsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_app_settings_are_public_and_return_defaults(): void
    {
        $response = $this->getJson('/api/v1/app-settings')->assertOk();

        $this->assertSame('PlayBook', $response->json('data.business_name'));
        $this->assertNotSame('', $response->json('data.cancellation_policy'));
        $this->assertArrayHasKey('checkin_policy', $response->json('data'));
    }

    public function test_app_settings_reflect_saved_values(): void
    {
        Setting::query()->create(['key' => 'contact_phone', 'value' => '0812-0000-1111']);
        Setting::query()->create(['key' => 'business_name', 'value' => 'PlayBook Sedati']);

        $response = $this->getJson('/api/v1/app-settings')->assertOk();

        $this->assertSame('0812-0000-1111', $response->json('data.contact_phone'));
        $this->assertSame('PlayBook Sedati', $response->json('data.business_name'));
    }
}
