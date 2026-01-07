<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
         $this->call(UserTableSeeder::class);
      //   $this->call(NumbersTableSeeder::class);
         $this->call(PlansTableSeeder::class);
         $this->call(GatewayPrefillSeeder::class);
         $this->call(LandingPageTableSeeder::class);
         $this->call(CustomerSeeder::class);

    }
}
