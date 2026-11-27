<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = 'admin@admin.com';
        $password = 123456;

        Admin::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => 'momen',
                'password' => Hash::make($password),
                'is_active' => true,
            ],
        );
    }
}
