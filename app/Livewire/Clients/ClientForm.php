<?php

namespace App\Livewire\Clients;

use App\Domain\Client\Models\Client;
use App\Domain\Shared\Enums\ClientStatus;
use App\Domain\Shared\Enums\ClientType;
use App\Services\ImageUploadService;
use Illuminate\Validation\Rules\Enum;
use Livewire\Component;
use Livewire\WithFileUploads;

class ClientForm extends Component
{
    use WithFileUploads;

    public ?Client $client = null;
    public bool $isEditMode = false;

    public string $name = '';
    public ?string $email = null;
    public ?string $phone = null;
    public ?string $website = null;
    public ?string $address = null;
    public ?string $city = null;
    public ?string $state = null;
    public ?string $postal_code = null;
    public ?string $country = null;
    public string $type = 'company';
    public string $status = 'active';
    public ?string $notes = null;
    public $logo = null;
    public ?string $existingLogo = null;

    public function mount(?Client $client = null): void
    {
        if (! $client) {
            return;
        }

        $this->client = Client::findOrFail($client->id);
        $this->isEditMode = true;

        $this->name = $this->client->name;
        $this->email = $this->client->email;
        $this->phone = $this->client->phone;
        $this->website = $this->client->website;
        $this->address = $this->client->address;
        $this->city = $this->client->city;
        $this->state = $this->client->state;
        $this->postal_code = $this->client->postal_code;
        $this->country = $this->client->country;
        $this->type = $this->client->type?->value ?? 'company';
        $this->status = $this->client->status?->value ?? 'active';
        $this->notes = $this->client->notes;
        $this->existingLogo = $this->client->logo;
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url', 'max:255'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:50'],
            'country' => ['nullable', 'string', 'max:255'],
            'type' => ['required', new Enum(ClientType::class)],
            'status' => ['required', new Enum(ClientStatus::class)],
            'notes' => ['nullable', 'string'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,svg,webp', 'max:2048'],
        ];
    }

    public function save(): void
    {
        $validated = $this->validate();

        // Handle logo upload
        if ($this->logo) {
            $imageService = new ImageUploadService();

            if ($this->client) {
                // Delete old logo if exists
                $this->client->deleteOldLogo();
                // Upload new logo
                $validated['logo'] = $imageService->uploadLogo($this->logo, 'client', $this->client->id);
            }
        } else {
            // Remove logo from validated data if not uploading
            unset($validated['logo']);
        }

        if ($this->client) {
            $this->client->update($validated);
            session()->flash('message', 'Client updated successfully');
            $this->redirect(route('clients.show', $this->client->id), navigate: true);
            return;
        }

        // Create client first
        $client = Client::create($validated);

        // If logo was uploaded, re-upload with correct ID
        if ($this->logo) {
            $imageService = new ImageUploadService();
            $logoFilename = $imageService->uploadLogo($this->logo, 'client', $client->id);
            $client->update(['logo' => $logoFilename]);
        }

        session()->flash('message', 'Client created successfully');
        $this->redirect(route('clients.show', $client->id), navigate: true);
    }

    public function removeLogo(): void
    {
        if ($this->client && $this->client->logo) {
            $this->client->deleteOldLogo();
            $this->client->update(['logo' => null]);
            $this->existingLogo = null;
            session()->flash('message', 'Logo removed successfully');
        }
    }

    public function render()
    {
        return view('livewire.clients.client-form', [
            'statusOptions' => ClientStatus::cases(),
            'typeOptions' => ClientType::cases(),
        ]);
    }
}
