<?php

namespace App\Livewire\Dashboard;

use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\ProjectStatus;
use App\Domain\Shared\Models\Activity;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Stats extends Component
{
    #[Computed]
    public function stats(): array
    {
        return [
            'total_clients' => Client::count(),
            'active_projects' => Project::where('status', ProjectStatus::IN_PROGRESS)->count(),
            'completed_projects' => Project::where('status', ProjectStatus::COMPLETED)->count(),
            'total_activities' => Activity::count(),
        ];
    }

    public function render()
    {
        return view('livewire.dashboard.stats');
    }
}
