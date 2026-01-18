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
            'message_body' => $this->faker->paragraph(),
            'status' => $this->faker->randomElement(['importing', 'running', 'completed', 'paused']),
            'from_number' => $this->faker->phoneNumber(),
            'to_number' => json_encode([$this->faker->phoneNumber()]),
            'start_date' => now()->format('Y-m-d'),
            'end_date' => now()->addDays(7)->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '17:00',
            'message_send_rate' => 100,
        ];
    }
}
