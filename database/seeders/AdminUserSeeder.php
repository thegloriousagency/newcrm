<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Uses firstOrCreate to avoid duplicate entries and preserve existing data.
     */
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'admin@crm.test'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        if ($user->wasRecentlyCreated) {
            $this->command->info('✓ Admin user created (admin@crm.test / password)');
        } else {
            $this->command->info('✓ Admin user already exists (admin@crm.test / password)');
        }
    }
}
