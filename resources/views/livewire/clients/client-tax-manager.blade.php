<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h3 class="text-lg font-medium text-gray-900">Tax Rates</h3>
            <p class="text-sm text-gray-500">Manage tax rates for {{ $client->name }}</p>
        </div>
        <div class="flex items-center gap-3">
            <!-- Search -->
            <div class="relative">
                <input 
                    type="text" 
                    wire:model.live="search" 
                    placeholder="Search taxes..."
                    class="pl-10 pr-4 py-2 border border-gray-300 rounded-md text-sm focus:ring-blue-500 focus:border-blue-500"
                >
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>
            
            <!-- Add Tax Button -->
            <x-button wire:click="showCreateForm" variant="primary">
                Add Tax Rate
            </x-button>
        </div>
    </div>

    <!-- Flash Messages -->
    @if (session('message'))
        <div class="rounded-md bg-green-50 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-green-800">{{ session('message') }}</p>
                </div>
            </div>
        </div>
    @endif

    <!-- Tax Form -->
    @if ($showForm)
        <div class="bg-white shadow rounded-lg p-6 border border-gray-200">
            <h4 class="text-lg font-medium text-gray-900 mb-4">
                {{ $editingTaxId ? 'Edit Tax Rate' : 'Add Tax Rate' }}
            </h4>
            
            <form wire:submit.prevent="saveTax" class="space-y-4">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="text-sm font-medium text-gray-700">Tax Type</label>
                        <input 
                            type="text" 
                            wire:model="form.tax_type" 
                            class="mt-1 block w-full rounded-md border-gray-300"
                            placeholder="e.g., GST, VAT, Sales Tax"
                        >
                        @error('form.tax_type') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    
                    <div>
                        <label class="text-sm font-medium text-gray-700">Rate (%)</label>
                        <input 
                            type="number" 
                            step="0.001" 
                            min="0" 
                            max="100" 
                            wire:model="form.rate" 
                            class="mt-1 block w-full rounded-md border-gray-300"
                        >
                        @error('form.rate') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
                
                <div>
                    <label class="text-sm font-medium text-gray-700">Description</label>
                    <textarea 
                        wire:model="form.description" 
                        rows="3" 
                        class="mt-1 block w-full rounded-md border-gray-300"
                        placeholder="Optional description for this tax rate"
                    ></textarea>
                    @error('form.description') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div class="flex items-center">
                        <input 
                            type="checkbox" 
                            wire:model="form.is_default" 
                            id="is_default" 
                            class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                        >
                        <label for="is_default" class="ml-2 text-sm text-gray-700">Set as default tax</label>
                    </div>
                    
                    <div class="flex items-center">
                        <input 
                            type="checkbox" 
                            wire:model="form.is_active" 
                            id="is_active" 
                            class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                        >
                        <label for="is_active" class="ml-2 text-sm text-gray-700">Active</label>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="text-sm font-medium text-gray-700">Effective From</label>
                        <input 
                            type="date" 
                            wire:model="form.effective_from" 
                            class="mt-1 block w-full rounded-md border-gray-300"
                        >
                        @error('form.effective_from') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    
                    <div>
                        <label class="text-sm font-medium text-gray-700">Effective To</label>
                        <input 
                            type="date" 
                            wire:model="form.effective_to" 
                            class="mt-1 block w-full rounded-md border-gray-300"
                        >
                        @error('form.effective_to') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
                
                <div class="flex justify-end gap-3 pt-4">
                    <x-button type="button" variant="secondary" wire:click="cancel">Cancel</x-button>
                    <x-button type="submit" variant="primary">
                        {{ $editingTaxId ? 'Update' : 'Create' }} Tax Rate
                    </x-button>
                </div>
            </form>
        </div>
    @endif

    <!-- Tax Rates List -->
    <div class="bg-white shadow rounded-lg overflow-hidden">
        @if (count($taxes) > 0)
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tax Type</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Rate</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Effective Period</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach ($taxes as $tax)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="text-sm font-medium text-gray-900">{{ $tax['tax_type'] }}</div>
                                    @if ($tax['is_default'])
                                        <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">Default</span>
                                    @endif
                                </div>
                                @if ($tax['description'])
                                    <div class="text-sm text-gray-500 mt-1">{{ $tax['description'] }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-900">
                                {{ number_format($tax['rate'], 3) }}%
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if ($tax['is_active'])
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Active</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">Inactive</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                @if ($tax['effective_from'] || $tax['effective_to'])
                                    {{ $tax['effective_from'] ? \Carbon\Carbon::parse($tax['effective_from'])->format('M d, Y') : 'Always' }}
                                    @if ($tax['effective_to'])
                                        - {{ \Carbon\Carbon::parse($tax['effective_to'])->format('M d, Y') }}
                                    @endif
                                @else
                                    Always
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex justify-end gap-2">
                                    @if (!$tax['is_default'])
                                        <button 
                                            wire:click="setAsDefault({{ $tax['id'] }})" 
                                            class="text-blue-600 hover:text-blue-900 text-xs"
                                            title="Set as default"
                                        >
                                            Set Default
                                        </button>
                                    @endif
                                    
                                    <button 
                                        wire:click="editTax({{ $tax['id'] }})" 
                                        class="text-indigo-600 hover:text-indigo-900"
                                    >
                                        Edit
                                    </button>
                                    
                                    <button 
                                        wire:click="toggleActive({{ $tax['id'] }})" 
                                        class="{{ $tax['is_active'] ? 'text-yellow-600 hover:text-yellow-900' : 'text-green-600 hover:text-green-900' }}"
                                    >
                                        {{ $tax['is_active'] ? 'Deactivate' : 'Activate' }}
                                    </button>
                                    
                                    <button 
                                        wire:click="deleteTax({{ $tax['id'] }})" 
                                        class="text-red-600 hover:text-red-900"
                                        onclick="return confirm('Are you sure you want to delete this tax rate?')"
                                    >
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="p-8 text-center">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <h3 class="mt-2 text-sm font-medium text-gray-900">No tax rates</h3>
                <p class="mt-1 text-sm text-gray-500">Get started by creating your first tax rate.</p>
                <div class="mt-6">
                    <x-button wire:click="showCreateForm" variant="primary">
                        Add Tax Rate
                    </x-button>
                </div>
            </div>
        @endif
    </div>
</div>