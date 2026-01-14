<div>
    <div class="space-y-6">
        <div class="flex justify-between items-center">
            <input type="text" placeholder="Search billing profiles..." class="block w-full max-w-md rounded-md border-gray-300" wire:model.live.debounce.300ms="search" />
            
            <div class="flex space-x-4">
                <label class="inline-flex items-center">
                    <input type="checkbox" wire:model.live="showDeleted" class="rounded border-gray-300">
                    <span class="ml-2 text-sm text-gray-700">{{ __('Show Deleted') }}</span>
                </label>
                @if($billingProfiles->count() === 0 && !$showDeleted)
                    <a href="{{ route('billing-profiles.create') }}" wire:navigate class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-500 active:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        {{ __('Create First Billing Profile') }}
                    </a>
                @else
                    <a href="{{ route('billing-profiles.create') }}" wire:navigate class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-500 active:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        {{ __('Create Profile') }}
                    </a>
                @endif
            </div>
        </div>

        @if($billingProfiles->count() === 0 && !$showDeleted)
            <div class="text-center py-12">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 019-9z" />
                </svg>
                <h3 class="mt-2 text-lg font-semibold text-gray-900">{{ __('No Billing Profiles') }}</h3>
                <p class="mt-1 text-sm text-gray-500">{{ __('Create your first billing profile to get started with invoicing. Billing profiles represent you or your company on invoices.') }}</p>
                <div class="mt-6">
                    <a href="{{ route('billing-profiles.create') }}" wire:navigate class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md shadow-sm text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        {{ __('Create First Profile') }}
                    </a>
                </div>
            </div>
        @else

                <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Profile
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Contact
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Tax ID
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Status
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Updated
                                </th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($billingProfiles as $profile)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-10 w-10">
                                                @if($profile->logo_path)
                                                    <img class="h-10 w-10 rounded-full" src="{{ $profile->logo_url }}" alt="{{ $profile->name }}">
                                                @else
                                                    <div class="h-10 w-10 rounded-full bg-gray-300 flex items-center justify-center text-gray-600 font-medium">
                                                        {{ strtoupper(substr($profile->name, 0, 2)) }}
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-medium text-gray-900">
                                                    {{ $profile->name }}
                                                    @if($profile->is_default)
                                                        <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                            Default
                                                        </span>
                                                    @endif
                                                </div>
                                                @if($profile->legal_name)
                                                    <div class="text-sm text-gray-500">
                                                        {{ $profile->legal_name }}
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900">{{ $profile->email ?? '—' }}</div>
                                        <div class="text-sm text-gray-500">{{ $profile->phone ?? '—' }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        @if($profile->tax_id_label && $profile->tax_id_value)
                                            {{ $profile->tax_id_label }}: {{ $profile->tax_id_value }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if($profile->trashed())
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">Deleted</span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Active</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ $profile->updated_at->diffForHumans() }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                        @if(!$profile->trashed())
                                            @if(!$profile->is_default)
                                                <button wire:click="setDefault({{ $profile->id }})" class="text-blue-600 hover:text-blue-900">
                                                    Set Default
                                                </button>
                                            @endif
                                            <a href="{{ route('billing-profiles.show', $profile->id) }}" wire:navigate class="text-gray-600 hover:text-gray-900">
                                                View
                                            </a>
                                            <a href="{{ route('billing-profiles.edit', $profile->id) }}" wire:navigate class="text-indigo-600 hover:text-indigo-900">
                                                Edit
                                            </a>
                                            <button wire:click="delete({{ $profile->id }})" onclick="return confirm('Are you sure you want to delete this billing profile?')" class="text-red-600 hover:text-red-900">
                                                Delete
                                            </button>
                                        @else
                                            <button wire:click="restore({{ $profile->id }})" class="text-green-600 hover:text-green-900">
                                                Restore
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $billingProfiles->links() }}
                </div>
            @endif
        </div>
    </div>

</div>
