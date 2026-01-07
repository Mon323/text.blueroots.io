<?php

namespace Database\Factories;

use App\Models\Campaign;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

class CampaignFactory extends Factory
{
    protected $model = Campaign::class;

    public function definition()
    {
        return [
            'customer_id' => Customer::factory(),
            'title' => $this->faker->sentence(3),
            'message' => $this->faker->paragraph(),
            'status' => $this->faker->randomElement(['pending', 'running', 'completed', 'paused']),
            'schedule_type' => 'immediate',
        ];
    }
}
