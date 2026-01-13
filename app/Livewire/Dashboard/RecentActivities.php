<?php

namespace App\Livewire\Dashboard;

use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Project;
use App\Domain\Shared\Models\Activity;
use Livewire\Attributes\Computed;
use Livewire\Component;

class RecentActivities extends Component
{
    #[Computed]
    public function activities()
    {
        return Activity::with('causer')
            ->latest()
            ->take(10)
            ->get();
    }

    public function subjectUrl(Activity $activity): ?string
    {
        return match ($activity->subject_type) {
            Client::class => route('clients.show', $activity->subject_id),
            Project::class => route('projects.show', $activity->subject_id),
            default => null,
        };
    }

    public function render()
    {
        return view('livewire.dashboard.recent-activities');
    }
}
