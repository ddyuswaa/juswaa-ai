<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-stone-800 dark:text-stone-100">Custom instructions</h2>
    </x-slot>

    <div class="px-4 py-10 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-3xl">
            <div class="mb-8">
                <p class="text-sm leading-6 text-stone-600 dark:text-stone-400">Choose how Ddyuswaa responds. These preferences are saved to your account and used in your chats.</p>
            </div>

            <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm sm:p-8 dark:border-stone-800 dark:bg-stone-900">
                <livewire:settings.custom-instructions />
            </div>
        </div>
    </div>
</x-app-layout>
