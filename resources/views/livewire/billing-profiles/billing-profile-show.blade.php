<div>
    <div class="space-y-6">
        <div class="flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-900">{{ __('Billing Profile') }}</h1>
            <div class="flex space-x-2">
                @if(!$billingProfile->trashed())
                    @if(!$billingProfile->is_default)
                        <button wire:click="setDefault" class="inline-flex items-center px-4 py-2 bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-300 active:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition ease-in-out duration-150">
                            {{ __('Set as Default') }}
                        </button>
                    @endif
                    
                    <a href="{{ route('billing-profiles.edit', $billingProfile->id) }}" wire:navigate class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-500 active:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        {{ __('Edit') }}
                    </a>
                    
                    <button wire:click="delete" onclick="return confirm('Are you sure you want to delete this billing profile?')" class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-500 active:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        {{ __('Delete') }}
                    </button>
                @else
                    <button wire:click="restore" class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-500 active:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        {{ __('Restore') }}
                    </button>
                @endif
                
                <a href="{{ route('billing-profiles.index') }}" wire:navigate class="inline-flex items-center px-4 py-2 bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-300 active:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    {{ __('Back to List') }}
                </a>
            </div>
        </div>

        <div class="max-w-4xl">
            <!-- Status Badge -->
            <div class="mb-6">
                @if($billingProfile->trashed())
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">{{ __('Deleted') }}</span>
                @elseif($billingProfile->is_default)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">{{ __('Default Profile') }}</span>
                @else
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">{{ __('Active') }}</span>
                @endif
            </div>

            <!-- Profile Header -->
            <div class="bg-white shadow-sm rounded-lg p-6 mb-6">
                <div class="flex items-center space-x-4">
                    @if($billingProfile->logo_path)
                        <img class="h-16 w-16 rounded-full" src="{{ $billingProfile->logo_url }}" alt="{{ $billingProfile->name }}">
                    @else
                        <div class="h-16 w-16 rounded-full bg-gray-300 flex items-center justify-center text-gray-600 font-medium text-xl">
                            {{ strtoupper(substr($billingProfile->name, 0, 2)) }}
                        </div>
                    @endif
                    
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900">{{ $billingProfile->name }}</h2>
                        @if($billingProfile->legal_name)
                            <p class="text-gray-600">{{ $billingProfile->legal_name }}</p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Information Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Contact Information -->
                <div class="bg-white shadow-sm rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">{{ __('Contact Information') }}</h3>
                    
                    <dl class="space-y-3">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">{{ __('Email') }}</dt>
                            <dd class="text-sm text-gray-900">{{ $billingProfile->email ?? '—' }}</dd>
                        </div>
                        
                        <div>
                            <dt class="text-sm font-medium text-gray-500">{{ __('Phone') }}</dt>
                            <dd class="text-sm text-gray-900">{{ $billingProfile->phone ?? '—' }}</dd>
                        </div>
                        
                        <div>
                            <dt class="text-sm font-medium text-gray-500">{{ __('Website') }}</dt>
                            <dd class="text-sm text-gray-900">
                                @if($billingProfile->website)
                                    <a href="{{ $billingProfile->website }}" target="_blank" class="text-blue-600 hover:text-blue-900">
                                        {{ $billingProfile->website }}
                                    </a>
                                @else
                                    —
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>

                <!-- Invoicing Settings -->
                <div class="bg-white shadow-sm rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">{{ __('Invoicing Settings') }}</h3>
                    
                    <dl class="space-y-3">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">{{ __('Default Currency') }}</dt>
                            <dd class="text-sm text-gray-900">{{ $billingProfile->default_currency->name ?? $billingProfile->default_currency }}</dd>
                        </div>
                        
                        <div>
                            <dt class="text-sm font-medium text-gray-500">{{ __('Created') }}</dt>
                            <dd class="text-sm text-gray-900">{{ $billingProfile->created_at->format('M j, Y') }}</dd>
                        </div>
                        
                        <div>
                            <dt class="text-sm font-medium text-gray-500">{{ __('Last Updated') }}</dt>
                            <dd class="text-sm text-gray-900">{{ $billingProfile->updated_at->diffForHumans() }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Address -->
                <div class="bg-white shadow-sm rounded-lg p-6 md:col-span-2">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">{{ __('Address') }}</h3>
                    
                    <div class="text-sm text-gray-900">
                        @if($billingProfile->formatted_address)
                            <div class="whitespace-pre-line">{{ $billingProfile->formatted_address }}</div>
                        @else
                            <p class="text-gray-500">{{ __('No address information provided.') }}</p>
                        @endif
                    </div>
                </div>

                <!-- Tax Information -->
                <div class="bg-white shadow-sm rounded-lg p-6 md:col-span-2">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">{{ __('Tax Information') }}</h3>
                    
                    @if($billingProfile->tax_id_label && $billingProfile->tax_id_value)
                        <dl class="space-y-3">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">{{ $billingProfile->tax_id_label }}</dt>
                                <dd class="text-sm text-gray-900">{{ $billingProfile->tax_id_value }}</dd>
                            </div>
                        </dl>
                    @else
                        <p class="text-gray-500">{{ __('No tax information provided.') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>