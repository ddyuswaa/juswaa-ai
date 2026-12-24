<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<nav x-data="{ open: false }" class="border-b border-stone-200 bg-white dark:border-stone-800 dark:bg-stone-900">
    <!-- Primary Navigation Menu -->
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 justify-between">
            <div class="flex">
                <!-- Logo -->
                <div class="flex shrink-0 items-center">
                    <a href="{{ route('chats.index') }}" wire:navigate class="flex items-center gap-2 rounded-lg text-base font-semibold tracking-tight text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:text-stone-100">
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-stone-900 text-sm font-semibold text-white dark:bg-stone-100 dark:text-stone-900">J</span>
                        Ddyuswaa
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link :href="route('chats.index')" :active="request()->routeIs('chats.*')" wire:navigate>
                        {{ __('Chats') }}
                    </x-nav-link>
                    <x-nav-link :href="route('settings.memory')" :active="request()->routeIs('settings.memory')" wire:navigate>
                        {{ __('Memory') }}
                    </x-nav-link>
                    <x-nav-link :href="route('settings.custom-instructions')" :active="request()->routeIs('settings.custom-instructions')" wire:navigate>
                        {{ __('Settings') }}
                    </x-nav-link>
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:ms-6 sm:flex sm:items-center">
                <x-theme-toggle class="me-3" />
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button type="button" aria-haspopup="menu" x-bind:aria-expanded="open.toString()" class="inline-flex items-center rounded-lg border border-transparent bg-white px-3 py-2 text-sm font-medium leading-4 text-stone-600 transition duration-150 ease-in-out hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:bg-stone-900 dark:text-stone-300 dark:hover:text-white">
                            <div x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>

                            <div class="ms-1">
                                <svg class="h-4 w-4 fill-current" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile')" wire:navigate>
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <x-dropdown-link :href="route('settings.custom-instructions')" wire:navigate>
                            {{ __('Settings') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <button wire:click="logout" type="button" class="w-full text-start">
                            <x-dropdown-link>
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </button>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center gap-2 sm:hidden">
                <x-theme-toggle />
                <button type="button" @click="open = ! open" x-bind:aria-expanded="open.toString()" aria-controls="mobile-menu" aria-label="Toggle navigation menu" class="inline-flex items-center justify-center rounded-lg p-2 text-stone-500 transition duration-150 ease-in-out hover:bg-stone-100 hover:text-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:text-stone-400 dark:hover:bg-stone-800 dark:hover:text-stone-100">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div id="mobile-menu" :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="space-y-1 pb-3 pt-2">
            <x-responsive-nav-link :href="route('chats.index')" :active="request()->routeIs('chats.*')" wire:navigate>
                {{ __('Chats') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('settings.memory')" :active="request()->routeIs('settings.memory')" wire:navigate>
                {{ __('Memory') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('settings.custom-instructions')" :active="request()->routeIs('settings.custom-instructions')" wire:navigate>
                {{ __('Settings') }}
            </x-responsive-nav-link>
        </div>

        <!-- Responsive Settings Options -->
        <div class="border-t border-stone-200 pb-1 pt-4 dark:border-stone-800">
            <div class="px-4">
                <div class="text-base font-medium text-stone-800 dark:text-stone-100" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>
                <div class="text-sm font-medium text-stone-500 dark:text-stone-400">{{ auth()->user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile')" wire:navigate>
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <button wire:click="logout" type="button" class="w-full text-start">
                    <x-responsive-nav-link>
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </button>
            </div>
        </div>
    </div>
</nav>
