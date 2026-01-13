<?php

namespace App\Providers;

use App\Domain\Task\Models\Task;
use App\Policies\TaskPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Task::class => TaskPolicy::class,
        \App\Domain\Client\Models\Client::class => \App\Policies\ClientPolicy::class,
        \App\Domain\Project\Models\Project::class => \App\Policies\ProjectPolicy::class,
        \App\Domain\Project\Models\Payment::class => \App\Policies\PaymentPolicy::class,
        \App\Domain\Shared\Models\Activity::class => \App\Policies\ActivityPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();
    }
}
