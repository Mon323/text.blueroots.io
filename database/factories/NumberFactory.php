<?php

namespace Database\Factories;

use App\Models\Number;
use Illuminate\Database\Eloquent\Factories\Factory;

class NumberFactory extends Factory
{
    protected $model = Number::class;

    public function definition(): array
    {
        return [
            'number' => '+1' . $this->faker->numerify('##########'),
            'status' => 'active',
            'from' => 'infobip',
            'capabilities' => json_encode(['sms' => true, 'mms' => true]),
            'price' => $this->faker->randomFloat(2, 1.00, 50.00),
            'admin_id' => null,
            'customer_id' => null,
        ];
    }
}
