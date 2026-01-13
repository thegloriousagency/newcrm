<div class="space-y-6">
<div class="flex justify-end">
<a href="{{ route('clients.index') }}" class="text-sm text-gray-600 hover:text-gray-800">Back to Clients</a>
</div>
<form wire:submit.prevent="save" class="bg-white shadow rounded-lg p-6 space-y-6">
<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
<div>
<label class="text-sm font-medium text-gray-700">Name</label>
<input type="text" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="name" />
 @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div>
<label class="text-sm font-medium text-gray-700">Email</label>
<input type="email" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="email" />
 @error('email') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div>
<label class="text-sm font-medium text-gray-700">Phone</label>
<input type="text" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="phone" />
 @error('phone') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div>
<label class="text-sm font-medium text-gray-700">Website</label>
<input type="text" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="website" />
 @error('website') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
</div>
<div>
<label class="text-sm font-medium text-gray-700">Address</label>
<input type="text" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="address" />
 @error('address') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div class="grid grid-cols-1 gap-4 md:grid-cols-3">
<div>
<label class="text-sm font-medium text-gray-700">City</label>
<input type="text" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="city" />
 @error('city') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div>
<label class="text-sm font-medium text-gray-700">State</label>
<input type="text" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="state" />
 @error('state') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div>
<label class="text-sm font-medium text-gray-700">Postal Code</label>
<input type="text" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="postal_code" />
 @error('postal_code') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
</div>
<div>
<label class="text-sm font-medium text-gray-700">Country</label>
<input type="text" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="country" />
 @error('country') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
<div>
<label class="text-sm font-medium text-gray-700">Type</label>
<select class="mt-1 block w-full rounded-md border-gray-300" wire:model="type">
 @foreach ($typeOptions as $option)
 <option value="{{ $option->value }}">{{ $option->label() }}</option>
 @endforeach
 </select>
 @error('type') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div>
<label class="text-sm font-medium text-gray-700">Status</label>
<select class="mt-1 block w-full rounded-md border-gray-300" wire:model="status">
 @foreach ($statusOptions as $option)
 <option value="{{ $option->value }}">{{ $option->label() }}</option>
 @endforeach
 </select>
 @error('status') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
</div>
<div>
<label class="text-sm font-medium text-gray-700">Notes</label>
<textarea rows="4" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="notes"></textarea>
 @error('notes') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div>
<label class="text-sm font-medium text-gray-700">Company Logo</label>

 @if($existingLogo)
 <div class="mt-2 mb-4 flex items-center gap-4">
<img src="{{ asset('storage/logos/clients/' . $existingLogo) }}"
 alt="Current logo"
 class="h-24 w-24 object-cover rounded-lg border border-gray-200">
<button wire:click="removeLogo"
 type="button"
 class="text-sm text-red-600 hover:text-red-800 font-medium">
 Remove Logo
 </button>
</div>
 @endif

 <input type="file"
 wire:model="logo"
 accept="image/jpeg,image/jpg,image/png,image/svg+xml,image/webp"
 class="mt-1 block w-full text-sm text-gray-500
 file:mr-4 file:py-2 file:px-4
 file:rounded-md file:border-0
 file:text-sm file:font-semibold
 file:bg-blue-50 file:text-blue-700
 hover:file:bg-blue-100">
<div wire:loading wire:target="logo" class="mt-2 text-sm text-gray-500">
 Uploading...
 </div>

 @if($logo)
 <div class="mt-3">
<p class="text-xs text-gray-500 mb-2">Preview:</p>
<img src="{{ $logo->temporaryUrl() }}"
 alt="Preview"
 class="h-24 w-24 object-cover rounded-lg border border-gray-200">
</div>
 @endif

 @error('logo') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 <p class="text-xs text-gray-500 mt-1">Supported formats: JPG, PNG, SVG, WebP. Max size: 2MB</p>
</div>
<div class="flex items-center justify-between">
<a href="{{ route('clients.index') }}" class="text-sm text-gray-600 hover:text-gray-800">Cancel</a>
<x-button type="submit" wire:loading.attr="disabled">
<span wire:loading.remove>Save Client</span>
<span wire:loading>Saving...</span>
</x-button>
</div>
</form>
</div>
