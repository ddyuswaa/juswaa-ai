{{-- Renders the index interface view. --}}
<x-app-layout>
    <div class="flex h-full min-h-0 bg-white text-stone-900 dark:bg-stone-950 dark:text-stone-100">
        <livewire:chat-sidebar />
        <section class="flex min-w-0 flex-1 items-center justify-center px-6 py-16 text-center">
            <div class="max-w-md">
                <div class="mx-auto mb-6 flex h-14 w-14 items-center justify-center rounded-2xl bg-stone-100 text-stone-700 dark:bg-stone-800 dark:text-stone-200">
                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2m0 14v2M3 12h2m14 0h2M5.64 5.64l1.42 1.42m9.88 9.88 1.42 1.42m0-12.72-1.42 1.42m-9.88 9.88-1.42 1.42M8 15.5c.7.9 2.05 1.5 4 1.5s3.3-.6 4-1.5M9 9h.01M15 9h.01" /></svg>
                </div>
                <h1 class="text-2xl font-semibold tracking-tight">What can I help with?</h1>
                <p class="mt-2 text-sm leading-6 text-stone-500 dark:text-stone-400">Start a new conversation or choose one from your history.</p>
                <form method="POST" action="{{ route('chats.store') }}" class="mt-7">
                    @csrf
                    <button class="inline-flex items-center gap-2 rounded-xl bg-stone-900 px-5 py-3 text-sm font-medium text-white transition hover:bg-stone-700 focus:outline-none focus:ring-2 focus:ring-stone-400 focus:ring-offset-2 dark:bg-stone-100 dark:text-stone-900 dark:hover:bg-white">
                        <span aria-hidden="true">+</span> New chat
                    </button>
                </form>
            </div>
        </section>
    </div>
    <livewire:chat-settings />
    <livewire:projects-modal />
</x-app-layout>
