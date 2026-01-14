<?php

namespace App\Livewire\Clients;

use App\Domain\Client\Models\Client;
use Livewire\Component;

class ClientDetails extends Component
{
    public Client $client;
    public string $tab = 'details';
    public bool $confirmingDelete = false;

    public function mount(Client $client): void
    {
        $this->client = Client::with(['projects.team', 'activities.causer', 'clientTaxes'])
            ->findOrFail($client->id);
    }

    public function delete(): void
    {
        $this->client->delete();
        $this->confirmingDelete = false;
        $this->dispatch('close-modal', 'confirm-client-detail-delete');
        session()->flash('message', 'Client deleted successfully');
        $this->redirect(route('clients.index'), navigate: true);
    }

    public function confirmDelete(): void
    {
        $this->confirmingDelete = true;
        $this->dispatch('open-modal', 'confirm-client-detail-delete');
    }

    public function render()
    {
        return view('livewire.clients.client-details');
    }
}
