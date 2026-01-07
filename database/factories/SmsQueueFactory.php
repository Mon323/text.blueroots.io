<?php

namespace Database\Factories;

use App\Models\SmsQueue;
use App\Models\Customer;
use App\Models\Campaign;
use Illuminate\Database\Eloquent\Factories\Factory;

class SmsQueueFactory extends Factory
{
    protected $model = SmsQueue::class;

    public function definition()
    {
        return [
            'customer_id' => Customer::factory(),
            'campaign_id' => Campaign::factory(),
            'to' => '1' . $this->faker->numerify('##########'),
            'from' => '1' . $this->faker->numerify('##########'),
            'message' => $this->faker->sentence(),
            'status' => $this->faker->randomElement(['pending', 'sent', 'delivered', 'failed']),
        ];
    }
}
