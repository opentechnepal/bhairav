<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class ApiDeviceTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_user_can_register_fcm_device(): void
    {
        $this->actingAsApiUser(User::factory()->create());

        $this->postJson('/api/v1/devices', [
            'fcm_token' => 'test-fcm-token-abc',
            'platform' => 'android',
        ])
            ->assertCreated()
            ->assertJsonPath('data.platform', 'android')
            ->assertJsonMissingPath('data.fcm_token');

        $this->assertDatabaseHas('user_devices', [
            'fcm_token' => 'test-fcm-token-abc',
            'platform' => 'android',
        ]);
    }

    public function test_logout_removes_device_when_fcm_token_sent(): void
    {
        $user = User::factory()->create();
        $this->actingAsApiUser($user);

        UserDevice::create([
            'user_id' => $user->id,
            'fcm_token' => 'remove-me',
            'platform' => 'ios',
            'last_seen_at' => now(),
        ]);

        $this->postJson('/api/v1/auth/logout', ['fcm_token' => 'remove-me'])
            ->assertSuccessful();

        $this->assertDatabaseMissing('user_devices', ['fcm_token' => 'remove-me']);
    }
}
