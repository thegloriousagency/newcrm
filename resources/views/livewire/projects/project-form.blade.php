<div class="space-y-6">
<div class="flex justify-end">
<a href="{{ route('projects.index') }}" class="text-sm text-gray-600 hover:text-gray-800">Back to Projects</a>
</div>
<form wire:submit.prevent="save" class="bg-white shadow rounded-lg p-6 space-y-6">
<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
<div>
<label class="text-sm font-medium text-gray-700">Client</label>
<select class="mt-1 block w-full rounded-md border-gray-300" wire:model="client_id">
<option value="">Select client</option>
 @foreach ($this->clients as $client)
 <option value="{{ $client->id }}">{{ $client->name }}</option>
 @endforeach
 </select>
 @error('client_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div>
<label class="text-sm font-medium text-gray-700">Project Name</label>
<input type="text" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="name" />
 @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
</div>
<div>
<label class="text-sm font-medium text-gray-700">Description</label>
<textarea rows="4" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="description"></textarea>
 @error('description') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div class="grid grid-cols-1 gap-4 md:grid-cols-3">
<div>
<label class="text-sm font-medium text-gray-700">Status</label>
<select class="mt-1 block w-full rounded-md border-gray-300" wire:model="status">
 @foreach ($statusOptions as $option)
 <option value="{{ $option->value }}">{{ $option->label() }}</option>
 @endforeach
 </select>
 @error('status') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div>
<label class="text-sm font-medium text-gray-700">Priority</label>
<select class="mt-1 block w-full rounded-md border-gray-300" wire:model="priority">
 @foreach ($priorityOptions as $option)
 <option value="{{ $option->value }}">{{ $option->label() }}</option>
 @endforeach
 </select>
 @error('priority') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div>
<label class="text-sm font-medium text-gray-700">Project Manager</label>
<select class="mt-1 block w-full rounded-md border-gray-300" wire:model="project_manager_id">
<option value="">Unassigned</option>
 @foreach ($this->users as $user)
 <option value="{{ $user->id }}">{{ $user->name }}</option>
 @endforeach
 </select>
 @error('project_manager_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
</div>
<div class="grid grid-cols-1 gap-4 md:grid-cols-3">
<div>
<label class="text-sm font-medium text-gray-700">Start Date</label>
<input type="date" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="start_date" />
 @error('start_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div>
<label class="text-sm font-medium text-gray-700">End Date</label>
<input type="date" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="end_date" />
 @error('end_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div>
<label class="text-sm font-medium text-gray-700">Deadline</label>
<input type="date" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="deadline" />
 @error('deadline') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
</div>
<div class="grid grid-cols-1 gap-4 md:grid-cols-3">
<div>
<label class="text-sm font-medium text-gray-700">Budget</label>
<input type="number" step="0.01" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="budget" />
 @error('budget') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div>
<label class="text-sm font-medium text-gray-700">Actual Cost</label>
<input type="number" step="0.01" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="actual_cost" />
 @error('actual_cost') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
            <div>
                <label class="text-sm font-medium text-gray-700">Currency</label>
                <select class="mt-1 block w-full rounded-md border-gray-300" wire:model="currency">
                    @foreach (\App\Domain\Shared\Enums\Currency::cases() as $currencyOption)
                        <option value="{{ $currencyOption->value }}">{{ $currencyOption->label() }}</option>
                    @endforeach
                </select>
                @error('currency') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
</div>
<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
<div>
<label class="text-sm font-medium text-gray-700">Estimated Hours</label>
<input type="number" step="0.01" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="estimated_hours" />
 @error('estimated_hours') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div>
<label class="text-sm font-medium text-gray-700">Hourly Rate</label>
<input type="number" step="0.01" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="hourly_rate" />
 @error('hourly_rate') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
</div>
@if ($isEditMode)
<div>
<label class="text-sm font-medium text-gray-700">Legacy Notes (read-only)</label>
<textarea rows="4" class="mt-1 block w-full rounded-md border-gray-300 bg-gray-50" wire:model.lazy="notes" readonly></textarea>
<p class="mt-1 text-xs text-gray-500">New notes should be added in the project notes feed.</p>
 @error('notes') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
@endif
<div>
<label class="text-sm font-medium text-gray-700">Project Logo</label>

 @if($existingLogo)
 <div class="mt-2 mb-4 flex items-center gap-4">
<img src="{{ asset('storage/logos/projects/' . $existingLogo) }}"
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
<a href="{{ route('projects.index') }}" class="text-sm text-gray-600 hover:text-gray-800">Cancel</a>
<x-button type="submit" wire:loading.attr="disabled">
<span wire:loading.remove>Save Project</span>
<span wire:loading>Saving...</span>
</x-button>
</div>
</form>
</div>
