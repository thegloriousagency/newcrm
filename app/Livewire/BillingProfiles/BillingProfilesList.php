<?php

namespace App\Livewire\BillingProfiles;

use App\Domain\Billing\Models\BillingProfile;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class BillingProfilesList extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    public string $search = '';
    public bool $showDeleted = false;

    protected $queryString = ['search'];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $billingProfile = BillingProfile::findOrFail($id);
        $this->authorize('delete', $billingProfile);

        $billingProfile->delete();

        session()->flash('message', 'Billing profile deleted successfully.');
    }

    public function restore(int $id): void
    {
        $billingProfile = BillingProfile::withTrashed()->findOrFail($id);
        $this->authorize('restore', $billingProfile);

        $billingProfile->restore();

        session()->flash('message', 'Billing profile restored successfully.');
    }

    public function setDefault(int $id): void
    {
        DB::transaction(function () use ($id) {
            // Unset current default
            BillingProfile::where('is_default', true)->update(['is_default' => false]);
            
            // Set new default
            $billingProfile = BillingProfile::findOrFail($id);
            $this->authorize('update', $billingProfile);
            $billingProfile->update(['is_default' => true]);
        });

        session()->flash('message', 'Default billing profile updated successfully.');
    }

    public function render()
    {
        $this->authorize('viewAny', BillingProfile::class);

        $query = $this->showDeleted ? BillingProfile::onlyTrashed() : BillingProfile::query();

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                    ->orWhere('legal_name', 'like', "%{$this->search}%")
                    ->orWhere('email', 'like', "%{$this->search}%");
            });
        }

        $billingProfiles = $query->orderBy('is_default', 'desc')
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.billing-profiles.billing-profiles-list', [
            'billingProfiles' => $billingProfiles,
        ]);
    }
}
