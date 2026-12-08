<aside x-data="{ open: false }" class="relative z-20 shrink-0">
    <button @click="open = !open" class="fixed left-3 top-3 z-30 inline-flex h-10 w-10 items-center justify-center rounded-xl border border-stone-200 bg-white text-stone-700 shadow-sm md:hidden dark:border-stone-700 dark:bg-stone-900 dark:text-stone-200" aria-label="Toggle sidebar">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" /></svg>
    </button>
    <div x-show="open" x-transition.opacity @click="open = false" class="fixed inset-0 bg-black/30 md:hidden" aria-hidden="true"></div>
    <div :class="open ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 flex w-[280px] flex-col border-r border-stone-200 bg-stone-50 px-3 py-4 transition-transform duration-200 md:sticky md:top-0 md:h-screen md:translate-x-0 dark:border-stone-800 dark:bg-stone-900">
        <div class="flex items-center justify-between px-2 pb-6">
            <a href="{{ route('chats.index') }}" class="flex items-center gap-2.5 rounded-lg text-base font-semibold tracking-tight text-stone-900 dark:text-stone-100" wire:navigate>
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-stone-900 text-sm font-semibold text-white">J</span>
                Ddyuswaa
            </a>
            <x-theme-toggle />
            <button @click="open = false" class="rounded-lg p-2 text-stone-500 hover:bg-stone-200 md:hidden dark:text-stone-400 dark:hover:bg-stone-800" aria-label="Close sidebar">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M18 6 6 18" /></svg>
            </button>
        </div>

        <form method="POST" action="{{ route('chats.store') }}">
            @csrf
            <button class="flex w-full items-center gap-2.5 rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-sm font-medium text-stone-800 shadow-sm transition hover:bg-stone-100 focus:outline-none focus:ring-2 focus:ring-stone-300 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-100 dark:hover:bg-stone-700">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" /></svg>
                New chat
            </button>
        </form>

        <div class="mt-7 flex items-center justify-between px-2">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">Recent</h2>
            <span class="text-xs text-stone-400 dark:text-stone-500">{{ $conversations->count() }}</span>
        </div>
        <ul class="mt-2 flex-1 space-y-1 overflow-y-auto pb-4">
            @forelse ($conversations as $conversation)
                <li wire:key="chat-{{ $conversation->id }}" class="group relative flex items-center rounded-xl {{ $conversation->id == $current ? 'bg-stone-200/80 dark:bg-stone-800' : 'hover:bg-stone-200/60 dark:hover:bg-stone-800/70' }}">
                    @if ($editingId == $conversation->id)
                        <div class="min-w-0 flex-1 px-2 py-1.5">
                            <input wire:model="editingTitle" wire:keydown.enter="saveRename" wire:keydown.escape="cancelRename" x-init="$nextTick(() => $el.focus())" class="w-full rounded-lg border-stone-300 bg-white px-2 py-1.5 text-sm focus:border-stone-500 focus:ring-stone-500 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100" maxlength="100" aria-label="Conversation title">
                            @error('editingTitle') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex pr-1">
                            <button wire:click="saveRename" class="rounded-md px-2 py-1 text-xs font-medium text-stone-700 hover:bg-white dark:text-stone-200 dark:hover:bg-stone-700">Save</button>
                            <button wire:click="cancelRename" class="rounded-md px-2 py-1 text-xs text-stone-500 hover:bg-white dark:text-stone-400 dark:hover:bg-stone-700">Cancel</button>
                        </div>
                    @else
                        <a href="{{ route('chats.show', $conversation) }}" wire:navigate @click="open = false" class="min-w-0 flex-1 truncate px-3 py-2.5 text-sm {{ $conversation->id == $current ? 'font-medium text-stone-900 dark:text-stone-100' : 'text-stone-600 dark:text-stone-300' }}">{{ $conversation->title }}</a>
                        <div class="mr-1 flex opacity-0 transition group-hover:opacity-100 group-focus-within:opacity-100">
                            <button wire:click="startRename('{{ $conversation->id }}')" class="rounded-lg p-1.5 text-stone-500 hover:bg-white hover:text-stone-900 dark:text-stone-400 dark:hover:bg-stone-700 dark:hover:text-white" aria-label="Rename conversation" title="Rename">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m16.86 4.49 2.65 2.65M4 20l4.2-.8L19.5 7.9a1.87 1.87 0 0 0-2.65-2.65L5.55 16.55 4 20Z" /></svg>
                            </button>
                            <button wire:click="delete('{{ $conversation->id }}')" wire:confirm="Delete this chat and all its messages?" class="rounded-lg p-1.5 text-stone-500 hover:bg-red-50 hover:text-red-600 dark:text-stone-400 dark:hover:bg-red-950 dark:hover:text-red-300" aria-label="Delete conversation" title="Delete">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16m-10 4v6m4-6v6M5 7l1 14h12l1-14M9 7V4h6v3" /></svg>
                            </button>
                        </div>
                    @endif
                </li>
            @empty
                <li class="px-3 py-3 text-sm leading-5 text-stone-500 dark:text-stone-400">Your conversations will show up here.</li>
            @endforelse
        </ul>

        <div class="border-t border-stone-200 pt-3 dark:border-stone-800">
            @auth
                <a href="{{ route('profile') }}" class="flex items-center gap-3 rounded-xl px-2 py-2 transition hover:bg-stone-200/70 dark:hover:bg-stone-800" wire:navigate>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-stone-200 text-sm font-semibold text-stone-700 dark:bg-stone-700 dark:text-stone-100">{{ str(auth()->user()->name)->substr(0, 1)->upper() }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-medium text-stone-800 dark:text-stone-100">{{ auth()->user()->name }}</span>
                        <span class="block truncate text-xs text-stone-500 dark:text-stone-400">{{ auth()->user()->email }}</span>
                    </span>
                    <svg class="h-4 w-4 text-stone-400" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/></svg>
                </a>
                <a href="{{ route('settings.custom-instructions') }}" wire:navigate class="mt-1 block rounded-xl px-3 py-2 text-sm text-stone-600 transition hover:bg-stone-200/70 hover:text-stone-900 dark:text-stone-300 dark:hover:bg-stone-800 dark:hover:text-white">Custom instructions</a>
            @else
                <div class="flex items-center gap-3 rounded-xl px-2 py-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-stone-200 text-sm font-semibold text-stone-700 dark:bg-stone-700 dark:text-stone-100">G</span>
                    <span class="text-sm font-medium text-stone-700 dark:text-stone-200">Guest session</span>
                </div>
            @endauth
        </div>
    </div>
</aside>
