{{-- Renders the memories interface view. --}}
<section class="space-y-10">
    <header>
        <h2 class="text-base font-semibold text-stone-900 dark:text-stone-100">Memory</h2>
        <p class="mt-1 text-sm leading-6 text-stone-500 dark:text-stone-400">Ddyuswaa can remember facts that you ask it to keep. Memories work in every chat. You can edit or delete them at any time.</p>
    </header>

    <section class="flex items-start justify-between gap-6 border-t border-stone-200 pt-8 dark:border-stone-800">
        <div>
            <p id="memory-switch-label" class="text-sm font-medium text-stone-800 dark:text-stone-100">Remember facts across chats</p>
            <p class="mt-1 text-sm leading-6 text-stone-500 dark:text-stone-400">
                {{ $memoryEnabled ? 'Memory is on. New memories are added only when you clearly ask or agree.' : 'Memory is off. Ddyuswaa does not save or use memories.' }}
            </p>
        </div>
        <button type="button" role="switch" aria-checked="{{ $memoryEnabled ? 'true' : 'false' }}" aria-labelledby="memory-switch-label"
            wire:click="toggleMemory"
            class="relative mt-0.5 inline-flex h-6 w-11 shrink-0 items-center rounded-full transition focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-stone-950 {{ $memoryEnabled ? 'bg-stone-900 dark:bg-stone-100' : 'bg-stone-300 dark:bg-stone-700' }}">
            <span class="inline-block h-4 w-4 rounded-full bg-white shadow transition-transform {{ $memoryEnabled ? 'translate-x-6 dark:bg-stone-900' : 'translate-x-1' }}"></span>
        </button>
    </section>

    <section class="space-y-4 border-t border-stone-200 pt-8 dark:border-stone-800">
        <div class="flex items-end justify-between gap-3">
            <div>
                <h3 class="text-sm font-medium text-stone-800 dark:text-stone-100">Saved memories</h3>
                <p class="mt-1 text-sm leading-6 text-stone-500 dark:text-stone-400">Up to {{ $maxMemories }} memories, {{ $maxLength }} characters each. Never save passwords, ID numbers, payment details, or health information.</p>
            </div>
            <span class="shrink-0 rounded-full bg-stone-100 px-2.5 py-0.5 text-xs tabular-nums text-stone-600 dark:bg-stone-800 dark:text-stone-300">{{ $memories->count() }}/{{ $maxMemories }}</span>
        </div>

        <ul class="divide-y divide-stone-200 rounded-xl border border-stone-200 bg-white dark:divide-stone-800 dark:border-stone-800 dark:bg-stone-900">
            @forelse ($memories as $memory)
                <li wire:key="memory-{{ $memory->id }}" class="px-4 py-3">
                    @if ((string) $editingId === (string) $memory->id)
                        <form wire:submit="saveEdit" class="space-y-2">
                            <label for="editing-memory" class="sr-only">Memory text</label>
                            <input id="editing-memory" type="text" wire:model="editingContent" maxlength="{{ $maxLength }}"
                                class="block w-full rounded-lg border-stone-300 bg-white text-sm text-stone-900 shadow-sm focus:border-stone-500 focus:ring-stone-500 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-100">
                            <x-input-error :messages="$errors->get('editingContent')" />
                            <div class="flex items-center gap-2">
                                <button type="submit"
                                    class="rounded-lg bg-stone-900 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:bg-stone-100 dark:text-stone-900 dark:hover:bg-white">Save</button>
                                <button type="button" wire:click="cancelEdit"
                                    class="rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-medium text-stone-700 transition hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:border-stone-700 dark:text-stone-200 dark:hover:bg-stone-800">Cancel</button>
                            </div>
                        </form>
                    @else
                        <div class="flex items-start justify-between gap-3">
                            <p class="min-w-0 flex-1 break-words text-sm leading-6 text-stone-800 dark:text-stone-100">{{ $memory->content }}</p>
                            <div class="flex shrink-0 items-center gap-1">
                                <button type="button" wire:click="startEdit('{{ $memory->id }}')"
                                    class="rounded-lg px-2 py-1 text-xs font-medium text-stone-600 transition hover:bg-stone-100 hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:text-stone-300 dark:hover:bg-stone-800 dark:hover:text-white">Edit</button>
                                <button type="button" wire:click="delete('{{ $memory->id }}')" wire:confirm="Delete this memory?"
                                    class="rounded-lg px-2 py-1 text-xs font-medium text-stone-600 transition hover:bg-red-50 hover:text-red-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:text-stone-300 dark:hover:bg-red-950 dark:hover:text-red-300">Delete</button>
                            </div>
                        </div>
                    @endif
                </li>
            @empty
                <li class="px-4 py-8 text-center text-sm text-stone-500 dark:text-stone-400">
                    No memories yet. Say “remember that …” in a chat to add one.
                </li>
            @endforelse
        </ul>
    </section>
</section>
