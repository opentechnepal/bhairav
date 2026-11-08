<?php

namespace Database\Factories;

use App\Models\Shop;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Shop>
 */
class ShopFactory extends Factory
{
    protected $model = Shop::class;

    public function definition(): array
    {
        $name = fake()->company();

        return [
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'name' => $name,
            'shipping_flat_rate' => 100,
            'esewa_enabled' => true,
            'khalti_enabled' => false,
            'imepay_enabled' => false,
            'cod_enabled' => true,
            'is_active' => true,
        ];
    }

    public function defaultShop(): static
    {
        return $this->state(fn () => [
            'slug' => 'default',
            'name' => 'Test Shop',
        ]);
    }
}
