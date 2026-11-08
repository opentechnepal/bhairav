<?php

namespace Database\Factories;

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 500, 5000);
        $shipping = 100;

        return [
            'shop_id' => Shop::factory(),
            'user_id' => User::factory(),
            'order_number' => 'ORD-'.fake()->unique()->numerify('######'),
            'status' => OrderStatus::Pending,
            'payment_status' => OrderPaymentStatus::Pending,
            'customer_name' => fake()->name(),
            'customer_email' => fake()->safeEmail(),
            'customer_phone' => '98'.fake()->numerify('########'),
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => fake()->streetAddress(),
            'subtotal' => $subtotal,
            'shipping_amount' => $shipping,
            'total' => $subtotal + $shipping,
            'payment_gateway' => 'cod',
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => [
            'payment_status' => OrderPaymentStatus::Paid,
            'status' => OrderStatus::Confirmed,
        ]);
    }
}
