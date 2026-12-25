<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(CarTypeSeeder::class);
        $this->call(CountrySeeder::class);
        $this->call(AdminSeeder::class);
        $this->call(FaqSeeder::class);
        $this->call(ContentPageSeeder::class);
        $this->call(ComplaintTypeSeeder::class);

        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
    }
}
