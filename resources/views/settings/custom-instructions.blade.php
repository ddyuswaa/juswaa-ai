<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold leading-tight text-stone-800 dark:text-stone-100">Settings</h2>
            <a href="{{ route('chats.index') }}" wire:navigate class="text-sm font-medium text-stone-600 hover:text-stone-900 dark:text-stone-300 dark:hover:text-white">Back to chats</a>
        </div>
    </x-slot>

    <div class="px-4 py-10 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-3xl">
            <div class="mb-8">
                <p class="text-sm leading-6 text-stone-600 dark:text-stone-400">Customize how Ddyuswaa responds and choose your color theme. Changes are saved to your account.</p>
            </div>

            <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm sm:p-8 dark:border-stone-800 dark:bg-stone-900">
                <livewire:settings.custom-instructions />
            </div>
        </div>
    </div>
</x-app-layout>
