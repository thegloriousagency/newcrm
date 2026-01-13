<?php

namespace App\Livewire\Tasks;

use App\Domain\Shared\Enums\TaskStatus;
use Livewire\Component;

class Completed extends Component
{
    public function openCreate(): void
    {
        $this->dispatch('openTaskForm', status: TaskStatus::INBOX->value);
    }

    public function render()
    {
        return view('livewire.tasks.completed');
    }
}
