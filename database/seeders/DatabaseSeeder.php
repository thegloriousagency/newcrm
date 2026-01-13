<?php

namespace Database\Seeders;

use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Payment;
use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\ClientStatus;
use App\Domain\Shared\Enums\ProjectStatus;
use App\Domain\Shared\Enums\TaskStatus;
use App\Domain\Task\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@crm.test'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password'),
            ]
        );

        $users = User::factory(10)->create();

        $clients = Client::factory(50)
            ->recycle([$admin, ...$users])
            ->create();

        $clients->each(function ($client) use ($admin, $users) {
            Project::factory(rand(1, 5))
                ->recycle([$admin, ...$users])
                ->for($client)
                ->create([
                    'created_by' => $admin->id,
                    'project_manager_id' => $users->random()->id,
                ])
                ->each(function ($project) use ($users) {
                    $project->team()->attach(
                        $users->random(rand(2, 5))->pluck('id'),
                        ['role' => 'member']
                    );

                    if (! $project->budget || $project->budget <= 0) {
                        return;
                    }

                    $paymentCount = rand(1, 3);
                    $remaining = (float) $project->budget;

                    for ($i = 0; $i < $paymentCount; $i++) {
                        $max = max(100, $remaining * 0.7);
                        $amount = round(min($remaining, fake()->randomFloat(2, 200, $max)), 2);
                        $remaining = max(0, $remaining - $amount);

                        Payment::create([
                            'project_id' => $project->id,
                            'amount' => $amount,
                            'payment_date' => fake()->dateTimeBetween('-6 months', 'now'),
                            'payment_method' => fake()->randomElement(Payment::METHODS),
                            'reference_number' => fake()->optional()->bothify('PAY-####'),
                            'notes' => fake()->optional()->sentence(),
                            'received_by' => $users->random()->id,
                        ]);
                    }
                });
        });

        $projects = Project::take(5)->get();

        Task::factory(5)->inbox()->create([
            'user_id' => $admin->id,
        ]);

        Task::factory(8)->state(function () use ($projects) {
            return [
                'status' => TaskStatus::TODO,
                'due_date' => fake()->dateTimeBetween('now', '+14 days'),
                'project_id' => $projects->isNotEmpty() && fake()->boolean(60)
                    ? $projects->random()->id
                    : null,
            ];
        })->create([
            'user_id' => $admin->id,
        ]);

        Task::factory(5)->state(function () use ($projects) {
            return [
                'status' => TaskStatus::IN_PROGRESS,
                'due_date' => fake()->dateTimeBetween('now', '+7 days'),
                'project_id' => $projects->isNotEmpty() && fake()->boolean(80)
                    ? $projects->random()->id
                    : null,
            ];
        })->create([
            'user_id' => $admin->id,
        ]);

        Task::factory(10)->completed()->create([
            'user_id' => $admin->id,
        ]);

        Task::factory(2)->overdue()->create([
            'user_id' => $admin->id,
        ]);

        $taskCount = Task::where('user_id', $admin->id)->count();

        $this->command->info('Database seeded successfully!');
        $this->command->info('Total clients: ' . Client::count());
        $this->command->info('Total projects: ' . Project::count());
        $this->command->info('Active clients: ' . Client::where('status', ClientStatus::ACTIVE)->count());
        $this->command->info('Active projects: ' . Project::where('status', ProjectStatus::IN_PROGRESS)->count());
        $this->command->info('Created ' . $taskCount . ' tasks');
    }
}
