<?php

namespace App\Livewire\Tasks;

use App\Domain\Shared\Enums\TaskStatus;
use Livewire\Component;

class AllTasks extends Component
{
    public function mount(): void
    {
        if (request()->routeIs('tasks.create')) {
            $this->openCreate();
        }
    }

    public function openCreate(): void
    {
        $this->dispatch('openTaskForm', status: TaskStatus::TODO->value);
    }

    public function render()
    {
        return view('livewire.tasks.all-tasks');
    }
}
