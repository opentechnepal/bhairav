<?php

namespace Database\Factories;

use App\Models\Cart;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Cart>
 */
class CartFactory extends Factory
{
    protected $model = Cart::class;

    public function definition(): array
    {
        return [
            'shop_id' => Shop::factory(),
            'user_id' => null,
            'session_id' => Str::random(40),
        ];
    }

    public function forUser(?User $user = null): static
    {
        return $this->state(fn () => [
            'user_id' => $user?->id ?? User::factory(),
            'session_id' => null,
        ]);
    }
}
