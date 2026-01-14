<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class RestoreDevEnvironment extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dev:restore {--full : Run full database seeder with fake data}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Restore development environment after tests wipe the database';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('🔧 Restoring development environment...');
        $this->newLine();

        // Check if admin user exists
        $adminExists = User::where('email', 'admin@crm.test')->exists();

        if ($adminExists) {
            $this->warn('⚠️  Admin user already exists. Your database is fine!');
            $this->info('   Email: admin@crm.test');
            $this->info('   Password: password');
            $this->newLine();

            if (!$this->option('full')) {
                return self::SUCCESS;
            }
        }

        if ($this->option('full')) {
            $this->info('Running full database seeder with fake data...');
            $this->call('db:seed', ['--class' => 'DatabaseSeeder']);
        } else {
            $this->info('Restoring admin user only...');
            $this->call('db:seed', ['--class' => 'AdminUserSeeder']);
        }

        $this->newLine();
        $this->info('✓ Development environment restored!');
        $this->info('  Login with: admin@crm.test / password');
        $this->newLine();

        if (!$this->option('full')) {
            $this->comment('💡 Tip: Run "php artisan dev:restore --full" to seed fake data too');
        }

        return self::SUCCESS;
    }
}
