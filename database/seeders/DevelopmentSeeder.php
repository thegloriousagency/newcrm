<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Development seeder that preserves your test data.
 * Run this after tests wipe your database: php artisan db:seed --class=DevelopmentSeeder
 */
class DevelopmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create/restore admin user with consistent credentials
        User::firstOrCreate(
            ['email' => 'admin@crm.test'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $this->command->info('✓ Admin user restored (admin@crm.test / password)');
        $this->command->info('');
        $this->command->info('Add your test data below or run additional seeders:');
        $this->command->info('  php artisan db:seed --class=DatabaseSeeder  # Full seed with fake data');
    }
}
