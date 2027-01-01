{{-- Renders the dashboard interface view. --}}
<x-app-layout title="Dashboard">
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-stone-800 dark:text-stone-100">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            <div class="overflow-hidden bg-white shadow-sm sm:rounded-xl dark:bg-stone-900">
                <div class="flex flex-col items-start gap-4 p-6 text-stone-900 dark:text-stone-100">
                    <p>{{ __("You're logged in!") }}</p>
                    <a href="{{ route('chats.index') }}" wire:navigate class="inline-flex items-center rounded-lg bg-stone-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:bg-stone-100 dark:text-stone-900 dark:hover:bg-white">
                        {{ __('Open chats') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
