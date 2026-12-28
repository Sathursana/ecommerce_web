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
        // Only this account can open resources/views/admin/index.blade.php
        User::updateOrCreate(
            ['email' => User::ADMIN_EMAIL],
            [
                'name' => 'Admin',
                'mobile' => '0700000001',
                'password' => 'Admin@12345',
                'utype' => User::TYPE_ADMIN,
            ]
        );

        User::updateOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'User',
                'mobile' => '0700000002',
                'password' => 'password',
                'utype' => User::TYPE_USER,
            ]
        );

        // Ensure no other account stays marked as admin
        User::where('email', '!=', User::ADMIN_EMAIL)
            ->where('utype', User::TYPE_ADMIN)
            ->update(['utype' => User::TYPE_USER]);

          $this->call([
            MonthSeeder::class
          ]);  
    }
}
