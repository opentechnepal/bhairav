<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class LocationApiTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_locations_api_returns_provinces(): void
    {
        $response = $this->getJson('/api/v1/locations');

        $response->assertOk()
            ->assertJsonStructure(['data' => ['provinces']]);
    }

    public function test_locations_api_returns_districts_for_province(): void
    {
        $response = $this->getJson('/api/v1/locations?province=Bagmati');

        $response->assertOk()
            ->assertJsonPath('data.districts.0', 'Bhaktapur');
    }

    public function test_locations_api_returns_municipalities_for_district(): void
    {
        $response = $this->getJson('/api/v1/locations?district=Kathmandu');

        $response->assertOk()
            ->assertJsonPath('data.municipalities.0', 'Kathmandu Metropolitan City');
    }

    public function test_locations_api_returns_wards_for_municipality(): void
    {
        $response = $this->getJson(
            '/api/v1/locations?district=Kathmandu&municipality=Kathmandu+Metropolitan+City',
        );

        $response->assertOk()
            ->assertJsonPath('data.wards.0', 1)
            ->assertJsonPath('data.wards.31', 32);
    }
}
