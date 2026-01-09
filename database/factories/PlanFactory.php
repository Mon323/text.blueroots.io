<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

class PlanFactory extends Factory
{
    protected $model = Plan::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->words(2, true) . ' Plan',
            'price' => $this->faker->randomFloat(2, 9.99, 999.99),
            'description' => $this->faker->sentence(),
            'status' => 'active',
            'added_by' => 'admin',
            'enable_for' => 'customer',
            'admin_id' => null,
        ];
    }
}
