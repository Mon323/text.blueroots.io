<?php

namespace Database\Factories;

use App\Models\CampaignStaff;
use App\Models\Campaign;
use Illuminate\Database\Eloquent\Factories\Factory;

class CampaignStaffFactory extends Factory
{
    protected $model = CampaignStaff::class;

    public function definition()
    {
        return [
            'campaign_id' => Campaign::factory(),
            'staff_id' => $this->faker->numberBetween(1, 100),
        ];
    }
}
