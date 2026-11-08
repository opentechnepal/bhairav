<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class ShopApiTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_shop_branding_api_returns_json(): void
    {
        $response = $this->getJson('/api/v1/shop');

        $response->assertOk()
            ->assertJsonPath('data.name', 'Test Shop')
            ->assertJsonPath('data.colors.primary', '#2563eb');

        $gateways = $response->json('data.payment_gateways');
        $this->assertContains('cod', $gateways);
        $this->assertContains('esewa', $gateways);
        $this->assertContains('khalti', $gateways);
    }
}
