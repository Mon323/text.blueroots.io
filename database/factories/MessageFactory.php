<?php

namespace Database\Factories;

use App\Models\Message;
use App\Models\Customer;
use App\Models\Campaign;
use Illuminate\Database\Eloquent\Factories\Factory;

class MessageFactory extends Factory
{
    protected $model = Message::class;

    public function definition()
    {
        return [
            'customer_id' => Customer::factory(),
            'campaign_id' => Campaign::factory(),
            'message' => $this->faker->paragraph(),
        ];
    }
}
