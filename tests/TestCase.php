<?php

namespace Tests;

use App\Models\User;
use App\Services\PushNotificationService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Sanctum\Sanctum;
use Mockery\MockInterface;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);

        $this->mock(PushNotificationService::class, function (MockInterface $mock) {
            $mock->shouldReceive('sendOrderStatusUpdate')->andReturnNull();
            $mock->shouldReceive('sendToUser')->andReturnNull();
        });
    }

    protected function actingAsApiUser(User $user): static
    {
        Sanctum::actingAs($user, [config('sanctum.token_ability', 'mobile-app')]);

        return $this;
    }
}
