<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class GenerateApiToken extends Command
{
    protected $signature = 'api:generate-token {email}';

    protected $description = 'Generate a Sanctum API token for the given user email.';

    public function handle(): int
    {
        $email = $this->argument('email');
        $user = User::where('email', $email)->first();

        if (! $user) {
            $this->error("User not found for email: {$email}");

            return self::FAILURE;
        }

        $token = $user->createToken('api-token')->plainTextToken;

        $this->info('Token generated successfully.');
        $this->line($token);
        $this->line('Usage: Authorization: Bearer {token}');

        return self::SUCCESS;
    }
}
