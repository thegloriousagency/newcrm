<div>
    <div class="space-y-6">
        <div class="flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-900">{{ $editing ? __('Edit Billing Profile') : __('Create Billing Profile') }}</h1>
            <a href="{{ route('billing-profiles.index') }}" wire:navigate class="inline-flex items-center px-4 py-2 bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-300 active:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition ease-in-out duration-150">
                {{ __('Back to List') }}
            </a>
        </div>

        <div class="max-w-3xl">
            <form wire:submit="save" class="space-y-6">
                <!-- Identity Section -->
                <div class="bg-white shadow-sm rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">{{ __('Identity') }}</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700">{{ __('Name') }} *</label>
                            <input type="text" wire:model="name" id="name" placeholder="e.g., Personal, Company Name" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        
                        <div>
                            <label for="legal_name" class="block text-sm font-medium text-gray-700">{{ __('Legal Name') }}</label>
                            <input type="text" wire:model="legal_name" id="legal_name" placeholder="Legal entity name (if different)" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                            @error('legal_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <!-- Contact Information -->
                <div class="bg-white shadow-sm rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">{{ __('Contact Information') }}</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700">{{ __('Email') }}</label>
                            <input type="email" wire:model="email" id="email" placeholder="contact@example.com" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        
                        <div>
                            <label for="phone" class="block text-sm font-medium text-gray-700">{{ __('Phone') }}</label>
                            <input type="text" wire:model="phone" id="phone" placeholder="+1 (555) 123-4567" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                            @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        
                        <div>
                            <label for="website" class="block text-sm font-medium text-gray-700">{{ __('Website') }}</label>
                            <input type="url" wire:model="website" id="website" placeholder="https://example.com" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                            @error('website') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <!-- Address -->
                <div class="bg-white shadow-sm rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">{{ __('Address') }}</h3>
                    
                    <div class="space-y-4">
                        <div>
                            <label for="address_line1" class="block text-sm font-medium text-gray-700">{{ __('Address Line 1') }}</label>
                            <input type="text" wire:model="address_line1" id="address_line1" placeholder="Street address" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                            @error('address_line1') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        
                        <div>
                            <label for="address_line2" class="block text-sm font-medium text-gray-700">{{ __('Address Line 2') }}</label>
                            <input type="text" wire:model="address_line2" id="address_line2" placeholder="Suite, unit, etc." class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                            @error('address_line2') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div>
                                <label for="city" class="block text-sm font-medium text-gray-700">{{ __('City') }}</label>
                                <input type="text" wire:model="city" id="city" placeholder="City" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                                @error('city') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                            
                            <div>
                                <label for="state" class="block text-sm font-medium text-gray-700">{{ __('State') }}</label>
                                <input type="text" wire:model="state" id="state" placeholder="State/Province" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                                @error('state') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                            
                            <div>
                                <label for="postal_code" class="block text-sm font-medium text-gray-700">{{ __('Postal Code') }}</label>
                                <input type="text" wire:model="postal_code" id="postal_code" placeholder="ZIP/Postal code" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                                @error('postal_code') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        
                        <div>
                            <label for="country" class="block text-sm font-medium text-gray-700">{{ __('Country') }}</label>
                            <input type="text" wire:model="country" id="country" placeholder="Country" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                            @error('country') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <!-- Tax Information -->
                <div class="bg-white shadow-sm rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">{{ __('Tax Information') }}</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="tax_id_label" class="block text-sm font-medium text-gray-700">{{ __('Tax ID Type') }}</label>
                            <input type="text" wire:model="tax_id_label" id="tax_id_label" placeholder="e.g., VAT, GST, EIN" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                            @error('tax_id_label') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        
                        <div>
                            <label for="tax_id_value" class="block text-sm font-medium text-gray-700">{{ __('Tax ID Number') }}</label>
                            <input type="text" wire:model="tax_id_value" id="tax_id_value" placeholder="Tax identification number" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                            @error('tax_id_value') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <!-- Invoicing Settings -->
                <div class="bg-white shadow-sm rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">{{ __('Invoicing Settings') }}</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="default_currency" class="block text-sm font-medium text-gray-700">{{ __('Default Currency') }} *</label>
                            <select wire:model="default_currency" id="default_currency" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="">{{ __('Select currency') }}</option>
                                @foreach($currencies as $currency)
                                    <option value="{{ $currency->value }}">{{ $currency->name }} ({{ $currency->value }})</option>
                                @endforeach
                            </select>
                            @error('default_currency') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        
                        <div class="flex items-start space-x-3 pt-6">
                            <input type="checkbox" wire:model="is_default" id="is_default" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500" />
                            <div>
                                <label for="is_default" class="block text-sm font-medium text-gray-700">{{ __('Set as default billing profile') }}</label>
                                <p class="text-sm text-gray-600">{{ __('This profile will be pre-selected when creating new invoices.') }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Submit Section -->
                <div class="flex items-center justify-end space-x-4">
                    <a href="{{ route('billing-profiles.index') }}" wire:navigate class="inline-flex items-center px-4 py-2 bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-300 active:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        {{ __('Cancel') }}
                    </a>
                    
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-500 active:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        {{ $editing ? __('Update Profile') : __('Create Profile') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
