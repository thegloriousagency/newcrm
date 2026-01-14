<div class="space-y-6">
    <div class="flex justify-end">
        <a href="{{ route('invoices.show', $invoice->id) }}" class="text-sm text-gray-600 hover:text-gray-800" wire:navigate>Back to Invoice</a>
    </div>

    <form wire:submit.prevent="save" class="bg-white shadow rounded-lg p-6 space-y-6">
        <div>
            <h2 class="text-lg font-semibold text-gray-900">Edit Invoice #{{ $invoice->number }}</h2>
            <p class="text-sm text-gray-500">Update invoice details. Only draft invoices can be edited.</p>
        </div>

        <div>
            <label class="text-sm font-medium text-gray-700">Project</label>
            @if ($this->selectedProject)
                <div class="mt-2 flex items-center justify-between rounded-md border border-gray-200 bg-gray-50 p-3">
                    <div>
                        <div class="text-sm font-medium text-gray-900">{{ $this->selectedProject->name }}</div>
                        <div class="text-xs text-gray-500">
                            {{ $this->selectedProject->client?->name ?? 'No client' }}
                        </div>
                    </div>
                    <button type="button" class="text-sm text-blue-600 hover:text-blue-700" wire:click="clearProjectSelection">Change</button>
                </div>
            @else
                <div class="mt-2">
                    <input type="text"
                        class="block w-full rounded-md border-gray-300"
                        placeholder="Search projects by name or client..."
                        wire:model.live.debounce.300ms="projectSearch" />
                    @error('project_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                    @if (strlen($projectSearch) >= 2)
                        <div class="mt-2 rounded-md border border-gray-200 bg-white shadow-sm">
                            @forelse ($this->projectResults as $project)
                                <button type="button"
                                    class="flex w-full items-center justify-between px-3 py-2 text-left text-sm hover:bg-gray-50"
                                    wire:click="selectProject({{ $project->id }})">
                                    <span class="font-medium text-gray-900">{{ $project->name }}</span>
                                    <span class="text-xs text-gray-500">{{ $project->client?->name ?? 'No client' }}</span>
                                </button>
                            @empty
                                <div class="px-3 py-2 text-sm text-gray-500">No projects match your search.</div>
                            @endforelse
                        </div>
                    @endif
                    @if (strlen($projectSearch) > 0 && strlen($projectSearch) < 2)
                        <p class="mt-1 text-xs text-gray-500">Type at least 2 characters to search.</p>
                    @endif
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <div class="flex items-center justify-between">
                    <label class="text-sm font-medium text-gray-700">Billing Profile</label>
                    @can('create', \App\Domain\Billing\Models\BillingProfile::class)
                        <a href="{{ route('billing-profiles.create') }}" target="_blank" class="text-xs text-blue-600 hover:text-blue-700">Create new profile</a>
                    @endcan
                </div>
                <select class="mt-1 block w-full rounded-md border-gray-300" wire:model.live="billing_profile_id">
                    <option value="">Select a billing profile</option>
                    @foreach ($this->billingProfiles as $profile)
                        <option value="{{ $profile->id }}">{{ $profile->name }}</option>
                    @endforeach
                </select>
                @error('billing_profile_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-sm font-medium text-gray-700">Currency</label>
                <select class="mt-1 block w-full rounded-md border-gray-300" wire:model.live="currency">
                    <option value="">Use billing profile default</option>
                    @foreach ($currencyOptions as $currencyOption)
                        <option value="{{ $currencyOption->value }}">{{ $currencyOption->label() }}</option>
                    @endforeach
                </select>
                @error('currency') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label class="text-sm font-medium text-gray-700">Issue Date</label>
                <input type="date" class="mt-1 block w-full rounded-md border-gray-300" wire:model.live="issue_date" />
                @error('issue_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-sm font-medium text-gray-700">Due Date</label>
                <input type="date" class="mt-1 block w-full rounded-md border-gray-300" wire:model.live="due_date" />
                @error('due_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label class="text-sm font-medium text-gray-700">Notes</label>
            <textarea rows="3" class="mt-1 block w-full rounded-md border-gray-300" wire:model.live="notes"></textarea>
            @error('notes') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="text-sm font-medium text-gray-700">Client Message</label>
            <textarea rows="3" class="mt-1 block w-full rounded-md border-gray-300" wire:model.live="client_message"></textarea>
            @error('client_message') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        @if (session('error'))
            <div class="rounded-md bg-red-50 p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-red-800">{{ session('error') }}</p>
                    </div>
                </div>
            </div>
        @endif

        <div class="flex items-center justify-between">
            <a href="{{ route('invoices.show', $invoice->id) }}" class="text-sm text-gray-600 hover:text-gray-800" wire:navigate>Cancel</a>
            <x-button type="submit" wire:loading.attr="disabled">
                <span wire:loading.remove>Update Invoice</span>
                <span wire:loading>Updating...</span>
            </x-button>
        </div>
    </form>
</div>