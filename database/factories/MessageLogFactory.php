<?php

namespace Database\Factories;

use App\Models\MessageLog;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

class MessageLogFactory extends Factory
{
    protected $model = MessageLog::class;

    public function definition()
    {
        return [
            'customer_id' => Customer::factory(),
            'from' => '1' . $this->faker->numerify('##########'),
            'to' => '1' . $this->faker->numerify('##########'),
            'body' => $this->faker->sentence(),
            'type' => $this->faker->randomElement(['inbox', 'sent', 'outbox']),
            'status' => $this->faker->randomElement(['succeed', 'failed', 'pending']),
            'is_read' => $this->faker->randomElement(['yes', 'no']),
        ];
    }
}
