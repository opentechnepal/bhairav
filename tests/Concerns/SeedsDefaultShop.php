<?php

namespace Tests\Concerns;

use App\Models\Shop;

trait SeedsDefaultShop
{
    protected function seedDefaultShop(): void
    {
        if (Shop::where('slug', 'default')->exists()) {
            return;
        }

        Shop::create([
            'slug' => 'default',
            'name' => 'Test Shop',
            'is_active' => true,
            'shipping_flat_rate' => 100,
            'esewa_enabled' => true,
            'khalti_enabled' => true,
            'cod_enabled' => true,
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedDefaultShop();
    }
}
