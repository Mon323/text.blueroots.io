<?php

namespace Database\Factories;

use App\Models\Contact;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContactFactory extends Factory
{
    protected $model = Contact::class;

    public function definition()
    {
        return [
            'customer_id' => Customer::factory(),
            'number' => '1' . $this->faker->numerify('##########'), // US format: 1 + 10 digits
            'first_name' => $this->faker->firstName(),
            'last_name' => $this->faker->lastName(),
            'email' => $this->faker->optional()->safeEmail(),
            'company' => $this->faker->optional()->company(),
            'unique_id' => $this->faker->unique()->uuid(),
            'label_id' => 0,
        ];
    }
}
