<div class="space-y-3">
    <form method="POST" action="{{ route('chats.store') }}">
        @csrf
        <button class="w-full px-3 py-2 bg-indigo-600 text-white rounded">+ New chat</button>
    </form>

    <ul class="space-y-1">
        @forelse ($conversations as $c)
            <li wire:key="chat-{{ $c->id }}"
                class="flex items-center gap-2 rounded px-2 py-1 {{ $c->id == $current ? 'bg-gray-200' : 'hover:bg-gray-100' }}">

                @if ($editingId == $c->id)
                    <div class="flex-1 min-w-0">
                        <input wire:model="editingTitle" wire:keydown.enter="saveRename" wire:keydown.escape="cancelRename"
                            x-init="$nextTick(() => $el.focus())" class="w-full rounded border-gray-300 text-sm py-1"
                            maxlength="100">
                        @error('editingTitle')
                            <p class="text-red-600 text-xs">{{ $message }}</p>
                        @enderror
                    </div>
                    <button wire:click="saveRename" class="text-xs text-indigo-600">Save</button>
                    <button wire:click="cancelRename" class="text-xs text-gray-500">Cancel</button>
                @else
                    <a href="{{ route('chats.show', $c) }}" class="flex-1 min-w-0 truncate text-sm">{{ $c->title }}</a>
                    <button wire:click="startRename('{{ $c->id }}')" class="text-xs text-gray-500">Rename</button>
                    <button wire:click="delete('{{ $c->id }}')" wire:confirm="Delete this chat and all its messages?"
                        class="text-xs text-red-600">Delete</button>
                @endif
            </li>
        @empty
            <li class="text-sm text-gray-500 px-2">No chats yet.</li>
        @endforelse
    </ul>
</div>