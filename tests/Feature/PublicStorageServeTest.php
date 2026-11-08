<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class PublicStorageServeTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_public_disk_serve_route_delivers_product_files(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/test-image.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');

        $this->get('/storage/products/test-image.svg')
            ->assertOk();
    }
}
