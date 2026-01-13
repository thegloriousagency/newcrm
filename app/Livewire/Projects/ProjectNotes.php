<?php

namespace App\Livewire\Projects;

use App\Domain\Project\Models\Project;
use App\Domain\Project\Models\ProjectNote;
use App\Domain\Shared\Models\Activity;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class ProjectNotes extends Component
{
    use WithPagination;

    public int $projectId;
    public string $body = '';
    public ?int $editingNoteId = null;
    public string $editBody = '';

    public function mount(int $projectId): void
    {
        $this->projectId = $projectId;

        $exists = Project::accessibleTo(auth()->user())
            ->whereKey($projectId)
            ->exists();

        if (! $exists) {
            abort(404);
        }
    }

    protected function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:5000'],
        ];
    }

    public function addNote(): void
    {
        $validated = $this->validate();

        $note = ProjectNote::create([
            'project_id' => $this->projectId,
            'user_id' => auth()->id(),
            'body' => $validated['body'],
        ]);

        Activity::create([
            'type' => 'note_created',
            'subject_type' => Project::class,
            'subject_id' => $this->projectId,
            'causer_id' => auth()->id(),
            'description' => "Note added to project '{$note->project?->name}'",
            'properties' => ['note_id' => $note->id],
        ]);

        $this->reset(['body']);
        $this->resetPage();
        $this->dispatch('projectNotesUpdated');
        session()->flash('message', 'Note added.');
    }

    public function startEdit(int $noteId): void
    {
        $note = $this->findNote($noteId);
        $this->editingNoteId = $note->id;
        $this->editBody = $note->body;
    }

    public function saveEdit(): void
    {
        if (! $this->editingNoteId) {
            return;
        }

        $this->validate([
            'editBody' => ['required', 'string', 'max:5000'],
        ]);

        $note = $this->findNote($this->editingNoteId);
        $note->update(['body' => $this->editBody]);

        Activity::create([
            'type' => 'note_updated',
            'subject_type' => Project::class,
            'subject_id' => $this->projectId,
            'causer_id' => auth()->id(),
            'description' => "Note updated on project '{$note->project?->name}'",
            'properties' => ['note_id' => $note->id],
        ]);

        $this->reset(['editingNoteId', 'editBody']);
        $this->dispatch('projectNotesUpdated');
        session()->flash('message', 'Note updated.');
    }

    public function cancelEdit(): void
    {
        $this->reset(['editingNoteId', 'editBody']);
    }

    public function deleteNote(int $noteId): void
    {
        $note = $this->findNote($noteId);
        $note->delete();

        Activity::create([
            'type' => 'note_deleted',
            'subject_type' => Project::class,
            'subject_id' => $this->projectId,
            'causer_id' => auth()->id(),
            'description' => "Note deleted from project '{$note->project?->name}'",
            'properties' => ['note_id' => $note->id],
        ]);

        $this->dispatch('projectNotesUpdated');
        session()->flash('message', 'Note deleted.');
    }

    protected function findNote(int $noteId): ProjectNote
    {
        $note = ProjectNote::query()
            ->where('project_id', $this->projectId)
            ->whereKey($noteId)
            ->first();

        if (! $note) {
            throw ValidationException::withMessages(['note' => 'Note not found.']);
        }

        return $note;
    }

    public function notes()
    {
        return ProjectNote::query()
            ->with('user:id,name')
            ->where('project_id', $this->projectId)
            ->latest()
            ->paginate(20);
    }

    public function render()
    {
        return view('livewire.projects.project-notes', [
            'notes' => $this->notes(),
        ]);
    }
}
