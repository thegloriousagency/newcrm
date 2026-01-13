<?php

namespace App\Livewire\Projects;

use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\ProjectPriority;
use App\Domain\Shared\Enums\ProjectStatus;
use App\Models\User;
use App\Services\ImageUploadService;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rules\Enum;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;

class ProjectForm extends Component
{
    use WithFileUploads;

    public ?Project $project = null;
    public bool $isEditMode = false;

    public ?int $client_id = null;
    public string $name = '';
    public ?string $description = null;
    public string $status = 'planning';
    public string $priority = 'medium';
    public ?string $start_date = null;
    public ?string $end_date = null;
    public ?string $deadline = null;
    public ?float $budget = null;
    public ?float $actual_cost = null;
    public ?float $estimated_hours = null;
    public ?float $hourly_rate = null;
    public string $currency = 'CAD';
    public ?int $project_manager_id = null;
    public ?string $notes = null;
    public $logo = null;
    public ?string $existingLogo = null;

    public function mount(?Project $project = null): void
    {
        if ($project) {
            $this->project = Project::findOrFail($project->id);
            $this->isEditMode = true;

            $this->client_id = $this->project->client_id;
            $this->name = $this->project->name;
            $this->description = $this->project->description;
            $this->status = $this->project->status?->value ?? 'planning';
            $this->priority = $this->project->priority?->value ?? 'medium';
            $this->start_date = $this->project->start_date?->toDateString();
            $this->end_date = $this->project->end_date?->toDateString();
            $this->deadline = $this->project->deadline?->toDateString();
            $this->budget = $this->project->budget !== null ? (float) $this->project->budget : null;
            $this->actual_cost = $this->project->actual_cost !== null ? (float) $this->project->actual_cost : null;
            $this->estimated_hours = $this->project->estimated_hours !== null ? (float) $this->project->estimated_hours : null;
            $this->hourly_rate = $this->project->hourly_rate !== null ? (float) $this->project->hourly_rate : null;
            $this->currency = $this->project->currency?->value ?? (string) $this->project->currency;
            $this->project_manager_id = $this->project->project_manager_id;
            $this->notes = $this->project->notes;
            $this->existingLogo = $this->project->logo;
            return;
        }

        $prefillClient = request()->query('client');
        if ($prefillClient) {
            $this->client_id = (int) $prefillClient;
        }
    }

    protected function rules(): array
    {
        return [
            'client_id' => ['required', 'exists:clients,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', new Enum(ProjectStatus::class)],
            'priority' => ['required', new Enum(ProjectPriority::class)],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'deadline' => ['nullable', 'date', 'after_or_equal:start_date'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'actual_cost' => ['nullable', 'numeric', 'min:0'],
            'estimated_hours' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'currency' => ['nullable', new Enum(\App\Domain\Shared\Enums\Currency::class)],
            'project_manager_id' => ['nullable', 'exists:users,id'],
            'notes' => ['nullable', 'string'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,svg,webp', 'max:2048'],
        ];
    }

    #[Computed]
    public function clients(): Collection
    {
        return Client::orderBy('name')->get(['id', 'name']);
    }

    #[Computed]
    public function users(): Collection
    {
        return User::orderBy('name')->get(['id', 'name']);
    }

    public function save(): void
    {
        $validated = $this->validate();
        $validated['actual_cost'] = $validated['actual_cost'] ?? 0;

        // Handle logo upload
        if ($this->logo) {
            $imageService = new ImageUploadService();

            if ($this->project) {
                // Delete old logo if exists
                $this->project->deleteOldLogo();
                // Upload new logo
                $validated['logo'] = $imageService->uploadLogo($this->logo, 'project', $this->project->id);
            }
        } else {
            // Remove logo from validated data if not uploading
            unset($validated['logo']);
        }

        if ($this->project) {
            $validated['notes'] = $this->project->notes;
            $this->project->update($validated);
            session()->flash('message', 'Project updated successfully');
            $this->redirect(route('projects.show', $this->project->id), navigate: true);
            return;
        }

        // Create project first
        $project = Project::create($validated);

        // If logo was uploaded, re-upload with correct ID
        if ($this->logo) {
            $imageService = new ImageUploadService();
            $logoFilename = $imageService->uploadLogo($this->logo, 'project', $project->id);
            $project->update(['logo' => $logoFilename]);
        }

        session()->flash('message', 'Project created successfully');
        $this->redirect(route('projects.show', $project->id), navigate: true);
    }

    public function removeLogo(): void
    {
        if ($this->project && $this->project->logo) {
            $this->project->deleteOldLogo();
            $this->project->update(['logo' => null]);
            $this->existingLogo = null;
            session()->flash('message', 'Logo removed successfully');
        }
    }

    public function render()
    {
        return view('livewire.projects.project-form', [
            'statusOptions' => ProjectStatus::cases(),
            'priorityOptions' => ProjectPriority::cases(),
        ]);
    }
}
