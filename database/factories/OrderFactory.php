<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $subtotal = fake()->randomElement([50000,75000,100000,150000,200000,250000,300000,350000,500000]);
        $method   = fake()->randomElement(['cash','gopay','ovo','dana','qris','bca','mandiri','shopeepay']);
        $fee      = ($method === 'cash') ? 0 : round($subtotal * 0.05);

        return [
            'order_number'    => 'ORD-' . str_pad(fake()->unique()->numberBetween(1, 99999), 4, '0', STR_PAD_LEFT),
            'customer_id'     => User::factory()->customer(),
            'worker_id'       => null,
            'category_id'     => ServiceCategory::inRandomOrder()->value('id'),
            'description'     => fake()->sentence(10),
            'location'        => fake()->address(),
            'subtotal'        => $subtotal,
            'discount_amount' => 0,
            'total_amount'    => $subtotal,
            'platform_fee'    => $fee,
            'worker_earning'  => $subtotal - $fee,
            'payment_method'  => $method,
            'status'          => fake()->randomElement(['waiting','confirmed','in_progress','completed','completed','completed','cancelled']),
            'notes'           => fake()->optional()->sentence(),
        ];
    }

    public function completed(): static
    {
        return $this->state([
            'status'       => 'completed',
            'completed_at' => now()->subDays(fake()->numberBetween(1, 60)),
        ]);
    }

    public function waiting(): static
    {
        return $this->state(['status' => 'waiting']);
    }
}
