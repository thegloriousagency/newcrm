<div class="space-y-6">
<livewire:tasks.quick-add-task status="{{ \App\Domain\Shared\Enums\TaskStatus::INBOX->value }}" />
<livewire:tasks.tasks-list view="upcoming" />
<livewire:tasks.task-form />
</div>
