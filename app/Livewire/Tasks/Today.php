<?php

namespace App\Livewire\Tasks;

use App\Domain\Shared\Enums\TaskStatus;
use Livewire\Component;

class Today extends Component
{
    public function openCreate(): void
    {
        $this->dispatch('openTaskForm', status: TaskStatus::TODO->value);
    }

    public function render()
    {
        return view('livewire.tasks.today');
    }
}
