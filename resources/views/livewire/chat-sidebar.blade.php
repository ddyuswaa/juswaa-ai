{{-- Renders the chat sidebar interface view. --}}
<aside x-data="{ open: false }" class="relative z-20 shrink-0">
    <button @click="open = !open" class="fixed left-3 top-3 z-30 inline-flex h-10 w-10 items-center justify-center rounded-xl border border-stone-200 bg-white text-stone-700 shadow-sm md:hidden dark:border-stone-700 dark:bg-stone-900 dark:text-stone-200" aria-label="Toggle sidebar">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" /></svg>
    </button>
    <div x-show="open" x-transition.opacity @click="open = false" class="fixed inset-0 bg-black/30 md:hidden" aria-hidden="true"></div>
    <div :class="open ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 flex w-[280px] flex-col border-r border-stone-200 bg-stone-50 px-3 py-4 transition-transform duration-200 md:sticky md:top-0 md:h-screen md:translate-x-0 dark:border-stone-800 dark:bg-stone-900">
        <div class="flex items-center justify-between px-2 pb-6">
            <a href="{{ route('chats.index') }}" class="flex items-center gap-2.5 rounded-lg text-base font-semibold tracking-tight text-stone-900 dark:text-stone-100" wire:navigate>
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-stone-900 text-sm font-semibold text-white dark:bg-stone-100 dark:text-stone-900">J</span>
                Ddyuswaa
            </a>
            <button @click="open = false" class="rounded-lg p-2 text-stone-500 hover:bg-stone-200 md:hidden dark:text-stone-400 dark:hover:bg-stone-800" aria-label="Close sidebar">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M18 6 6 18" /></svg>
            </button>
        </div>

        <form method="POST" action="{{ route('chats.store') }}">
            @csrf
            <button class="flex w-full items-center gap-2.5 rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-sm font-medium text-stone-800 shadow-sm transition hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-100 dark:hover:bg-stone-700">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" /></svg>
                New chat
            </button>
        </form>

        <div class="relative mt-3">
            <label for="chat-search" class="sr-only">Search chats</label>
            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-500 dark:text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path stroke-linecap="round" d="m20 20-3.5-3.5" /></svg>
            <input id="chat-search" type="search" wire:model.live.debounce.300ms="search" maxlength="100"
                placeholder="Search chats" autocomplete="off"
                class="w-full rounded-xl border border-stone-200 bg-white py-2 pl-9 pr-9 text-sm text-stone-800 placeholder:text-stone-500 focus:border-stone-400 focus:ring-stone-400 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-100 dark:placeholder:text-stone-400" />
            @if ($search !== '')
                <button type="button" wire:click="clearSearch"
                    class="absolute right-2 top-1/2 -translate-y-1/2 rounded-md p-1 text-stone-500 hover:bg-stone-200 hover:text-stone-900 dark:text-stone-400 dark:hover:bg-stone-700 dark:hover:text-white"
                    aria-label="Clear search" title="Clear search">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" /></svg>
                </button>
            @endif
        </div>

        <div class="mt-5 flex items-center justify-between gap-2 px-1">
            <div class="flex gap-1 rounded-xl bg-stone-200/60 p-0.5 dark:bg-stone-800/80" role="tablist" aria-label="Chat lists">
                <button wire:click="showAll" role="tab" aria-selected="{{ $filter === 'all' ? 'true' : 'false' }}"
                    class="rounded-[10px] px-2.5 py-1 text-xs font-medium transition {{ $filter === 'all' ? 'bg-white text-stone-900 shadow-sm dark:bg-stone-700 dark:text-stone-100' : 'text-stone-600 hover:text-stone-900 dark:text-stone-400 dark:hover:text-stone-100' }}">Recent</button>
                <button wire:click="showSaved" role="tab" aria-selected="{{ $filter === 'saved' ? 'true' : 'false' }}"
                    class="flex items-center gap-1 rounded-[10px] px-2.5 py-1 text-xs font-medium transition {{ $filter === 'saved' ? 'bg-white text-stone-900 shadow-sm dark:bg-stone-700 dark:text-stone-100' : 'text-stone-600 hover:text-stone-900 dark:text-stone-400 dark:hover:text-stone-100' }}">
                    Saved
                    <span class="text-[10px] tabular-nums text-stone-500 dark:text-stone-400">{{ $savedCount }}</span>
                </button>
            </div>
            <span class="text-xs text-stone-500 dark:text-stone-400">{{ $conversations->count() }}</span>
        </div>
        <ul class="mt-2 flex-1 space-y-1 overflow-y-auto pb-4" aria-live="polite">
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
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('chats.show', $conversation) }}" wire:navigate @click="open = false"
                                class="block truncate px-3 text-sm {{ isset($hints[$conversation->id]) ? 'pt-2.5 pb-0.5' : 'py-2.5' }} {{ $conversation->id == $current ? 'font-medium text-stone-900 dark:text-stone-100' : 'text-stone-600 dark:text-stone-300' }}">{{ $conversation->title }}</a>
                            @if (isset($hints[$conversation->id]))
                                <p class="truncate px-3 pb-2 text-xs text-stone-500 dark:text-stone-400">{{ $hints[$conversation->id] }}</p>
                            @endif
                        </div>
                        <div class="mr-1 flex transition md:opacity-0 md:group-hover:opacity-100 md:group-focus-within:opacity-100">
                            <button wire:click="toggleSaved('{{ $conversation->id }}')" aria-pressed="{{ $conversation->saved_at !== null ? 'true' : 'false' }}"
                                class="rounded-lg p-1.5 hover:bg-white dark:hover:bg-stone-700 {{ $conversation->saved_at !== null ? 'text-amber-500 hover:text-amber-600 dark:text-amber-400' : 'text-stone-500 hover:text-stone-900 dark:text-stone-400 dark:hover:text-white' }}"
                                aria-label="{{ $conversation->saved_at !== null ? 'Remove from saved' : 'Save conversation' }}"
                                title="{{ $conversation->saved_at !== null ? 'Remove from saved' : 'Save' }}">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="{{ $conversation->saved_at !== null ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" aria-hidden="true"><path d="m12 3.5 2.6 5.3 5.9.8-4.3 4.2 1 5.9-5.2-2.8-5.2 2.8 1-5.9-4.3-4.2 5.9-.8Z" /></svg>
                            </button>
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
                <li class="px-3 py-3 text-sm leading-5 text-stone-500 dark:text-stone-400">
                    @if ($searching)
                        No chats match your search.
                    @elseif ($filter === 'saved')
                        No saved chats yet. Use the star to save a chat.
                    @else
                        Your conversations will show up here.
                    @endif
                </li>
            @endforelse
        </ul>

        <div class="space-y-1 border-t border-stone-200 pt-3 dark:border-stone-800">
            @auth
                <a href="{{ route('profile') }}" class="flex items-center gap-3 rounded-xl px-2 py-2 transition hover:bg-stone-200/70 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:hover:bg-stone-800" wire:navigate>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-stone-200 text-sm font-semibold text-stone-700 dark:bg-stone-700 dark:text-stone-100">{{ str(auth()->user()->name)->substr(0, 1)->upper() }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-medium text-stone-800 dark:text-stone-100">{{ auth()->user()->name }}</span>
                        <span class="block truncate text-xs text-stone-500 dark:text-stone-400">{{ auth()->user()->email }}</span>
                    </span>
                    <svg class="h-4 w-4 text-stone-400" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/></svg>
                </a>
            @else
                <p class="px-3 py-2 text-xs text-stone-500 dark:text-stone-400">Sign in or create an account to keep your chats with you.</p>
            @endauth
            @auth
                <button type="button" data-projects-trigger x-on:click="open = false; $dispatch('open-projects-modal')" class="block w-full rounded-xl px-3 py-2 text-left text-sm text-stone-600 transition hover:bg-stone-200/70 hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:text-stone-300 dark:hover:bg-stone-800 dark:hover:text-white">Projects</button>
            @endauth
            <button type="button" data-settings-trigger x-on:click="open = false; $dispatch('open-chat-settings')" class="block w-full rounded-xl px-3 py-2 text-left text-sm text-stone-600 transition hover:bg-stone-200/70 hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:text-stone-300 dark:hover:bg-stone-800 dark:hover:text-white">Settings</button>
        </div>
    </div>

    @if ($showSettings)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-black/40 p-4"
            role="dialog" aria-modal="true" aria-labelledby="settings-title"
            wire:keydown.escape.window="closeSettings">
            <div class="w-full max-w-lg rounded-2xl border border-stone-200 bg-white p-6 shadow-xl dark:border-stone-700 dark:bg-stone-900">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 id="settings-title" class="text-base font-semibold text-stone-900 dark:text-stone-100">Custom instructions</h2>
                        <p class="mt-1 text-sm leading-6 text-stone-500 dark:text-stone-400">Tell Ddyuswaa how to answer you. For example: “Answer in simple English.” Changes apply to your next reply.</p>
                    </div>
                    <button type="button" wire:click="closeSettings"
                        class="rounded-lg p-1.5 text-stone-500 hover:bg-stone-100 dark:text-stone-400 dark:hover:bg-stone-800"
                        aria-label="Close settings">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" /></svg>
                    </button>
                </div>

                @guest
                    <p class="mt-4 rounded-xl bg-stone-100 px-4 py-3 text-sm leading-6 text-stone-700 dark:bg-stone-800 dark:text-stone-200">
                        Custom instructions are saved to your account. Sign in to add them.
                    </p>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <a href="{{ route('login') }}" wire:navigate
                            class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:bg-stone-100 dark:text-stone-900 dark:hover:bg-white">
                            Sign in
                        </a>
                        <a href="{{ route('register') }}" wire:navigate
                            class="rounded-lg border border-stone-300 px-4 py-2 text-sm font-medium text-stone-700 transition hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:border-stone-700 dark:text-stone-200 dark:hover:bg-stone-800">
                            Create an account
                        </a>
                    </div>
                @endguest

                @auth
                <div class="mt-4">
                    <label for="custom-instructions" class="block text-sm font-medium text-stone-800 dark:text-stone-200">Your instructions</label>
                    <textarea id="custom-instructions" wire:model="instructions" rows="6" maxlength="1000"
                        placeholder="Answer in simple English."
                        class="mt-1 block w-full rounded-lg border-stone-300 bg-white text-sm text-stone-900 shadow-sm placeholder:text-stone-400 focus:border-stone-500 focus:ring-stone-500 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-100 dark:placeholder:text-stone-500"></textarea>
                    <div class="mt-1 flex items-center justify-between gap-3 text-xs text-stone-500 dark:text-stone-400">
                        <span>Up to 1,000 characters.</span>
                        <span class="tabular-nums">{{ mb_strlen($instructions) }}/1000</span>
                    </div>
                    @error('instructions') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div class="mt-5 flex flex-wrap items-center gap-3">
                    <button type="button" wire:click="saveInstructions"
                        class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:bg-stone-100 dark:text-stone-900 dark:hover:bg-white">
                        Save
                    </button>
                    <button type="button" wire:click="resetInstructions"
                        class="rounded-lg border border-stone-300 px-4 py-2 text-sm font-medium text-stone-700 transition hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:border-stone-700 dark:text-stone-200 dark:hover:bg-stone-800">
                        Reset to default
                    </button>
                    @if ($settingsMessage)
                        <span role="status" class="text-xs text-stone-600 dark:text-stone-300">{{ $settingsMessage }}</span>
                    @endif
                </div>
                @endauth
            </div>
        </div>
    @endif
</aside>
