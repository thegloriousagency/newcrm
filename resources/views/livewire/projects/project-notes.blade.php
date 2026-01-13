<div class="space-y-4">
    <form wire:submit.prevent="addNote" class="space-y-3">
        <div>
            <label class="text-sm font-medium text-gray-700">Add a note</label>
            <textarea rows="3" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="body" placeholder="Write a note..."></textarea>
            @error('body') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>
        <div class="flex justify-end">
            <x-button type="submit">Add Note</x-button>
        </div>
    </form>

    @if ($notes->count() === 0)
        <x-empty-state title="No notes yet" description="Add a note to keep project context and decisions." />
    @else
        <div class="space-y-3">
            @foreach ($notes as $note)
                <div class="rounded-lg border border-gray-100 p-4" wire:key="project-note-{{ $note->id }}">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex-1 space-y-2">
                            <div class="text-xs text-gray-500">
                                {{ $note->user?->name ?? 'Unknown' }} · {{ $note->created_at?->diffForHumans() }}
                            </div>

                            @if ($editingNoteId === $note->id)
                                <textarea rows="3" class="block w-full rounded-md border-gray-300" wire:model.lazy="editBody"></textarea>
                                @error('editBody') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            @else
                                <p class="text-sm text-gray-700 whitespace-pre-line">{{ $note->body }}</p>
                            @endif
                        </div>

                        <div class="flex items-center gap-2 text-xs text-gray-500">
                            @if ($editingNoteId === $note->id)
                                <button type="button" class="text-blue-600 hover:text-blue-700" wire:click="saveEdit">Save</button>
                                <button type="button" class="text-gray-500 hover:text-gray-700" wire:click="cancelEdit">Cancel</button>
                            @else
                                <button type="button" class="text-gray-500 hover:text-gray-700" wire:click="startEdit({{ $note->id }})">Edit</button>
                                <button type="button" class="text-red-600 hover:text-red-700" wire:click="deleteNote({{ $note->id }})">Delete</button>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="pt-2">
            {{ $notes->links() }}
        </div>
    @endif
</div>
