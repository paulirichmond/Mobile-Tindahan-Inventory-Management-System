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
        // User::factory(10)->create();

        User::updateOrCreate([
            'username' => 'owner',
        ], [
            'store_name' => 'Sample Sari-Sari Store',
            'owner_name' => 'Test Owner',
            'name' => 'Test User',
            'email' => 'test@example.com',
            'mobile_number' => '09123456789',
            'address' => 'Sample Address',
            'role' => 'owner',
            'password' => 'password',
        ]);
    }
}
