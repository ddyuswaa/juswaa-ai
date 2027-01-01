{{-- Renders the settings layout interface view. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Settings — Dyuswaa</title>

    <x-theme-script />

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans antialiased text-stone-900 dark:bg-stone-950 dark:text-stone-100">
    <div class="min-h-screen bg-stone-50 dark:bg-stone-950">
        <div class="mx-auto flex min-h-screen w-full max-w-5xl flex-col md:flex-row">
            <aside
                class="border-b border-stone-200 px-4 py-5 md:w-64 md:shrink-0 md:border-b-0 md:border-r md:px-4 md:py-8 dark:border-stone-800">
                <a href="{{ route('chats.index') }}" wire:navigate
                    class="inline-flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm font-semibold tracking-tight text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:text-stone-100">
                    <span
                        class="flex h-7 w-7 items-center justify-center rounded-lg bg-stone-900 text-xs font-semibold text-white dark:bg-stone-100 dark:text-stone-900">J</span>
                    Ddyuswaa
                </a>
                <a href="{{ route('chats.index') }}" wire:navigate
                    class="mt-4 inline-flex items-center gap-1.5 rounded-lg px-2 py-1.5 text-sm text-stone-600 transition hover:bg-stone-200/60 hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:text-stone-400 dark:hover:bg-stone-800 dark:hover:text-stone-100">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back to chats
                </a>

                <h1 class="mt-4 px-2 text-xl font-semibold tracking-tight text-stone-900 dark:text-stone-100">Settings
                </h1>

                <nav class="mt-4 space-y-1" aria-label="Settings sections">
                    @if (request()->routeIs('settings.custom-instructions'))
                        <a href="#ai-replies"
                            class="block rounded-lg px-2 py-1.5 text-sm font-medium text-stone-700 transition hover:bg-stone-200/60 hover:text-stone-900 dark:text-stone-300 dark:hover:bg-stone-800 dark:hover:text-stone-100">AI
                            replies</a>
                        <a href="#appearance"
                            class="block rounded-lg px-2 py-1.5 text-sm font-medium text-stone-700 transition hover:bg-stone-200/60 hover:text-stone-900 dark:text-stone-300 dark:hover:bg-stone-800 dark:hover:text-stone-100">Appearance</a>
                    @else
                        <a href="{{ route('settings.custom-instructions') }}" wire:navigate
                            class="block rounded-lg px-2 py-1.5 text-sm font-medium text-stone-700 transition hover:bg-stone-200/60 hover:text-stone-900 dark:text-stone-300 dark:hover:bg-stone-800 dark:hover:text-stone-100">AI
                            replies</a>
                        <a href="{{ route('settings.custom-instructions') }}#appearance" wire:navigate
                            class="block rounded-lg px-2 py-1.5 text-sm font-medium text-stone-700 transition hover:bg-stone-200/60 hover:text-stone-900 dark:text-stone-300 dark:hover:bg-stone-800 dark:hover:text-stone-100">Appearance</a>
                    @endif
                    <a href="{{ route('settings.memory') }}" wire:navigate
                        class="block rounded-lg px-2 py-1.5 text-sm font-medium transition {{ request()->routeIs('settings.memory') ? 'bg-stone-200/80 text-stone-900 dark:bg-stone-800 dark:text-stone-100' : 'text-stone-700 hover:bg-stone-200/60 hover:text-stone-900 dark:text-stone-300 dark:hover:bg-stone-800 dark:hover:text-stone-100' }}">Memory</a>
                    <a href="{{ route('projects.index') }}" wire:navigate
                        class="block rounded-lg px-2 py-1.5 text-sm font-medium transition {{ request()->routeIs('projects.index') ? 'bg-stone-200/80 text-stone-900 dark:bg-stone-800 dark:text-stone-100' : 'text-stone-700 hover:bg-stone-200/60 hover:text-stone-900 dark:text-stone-300 dark:hover:bg-stone-800 dark:hover:text-stone-100' }}">Projects</a>
                </nav>

                @auth
                    <div class="mt-6 hidden border-t border-stone-200 px-2 pt-4 md:block dark:border-stone-800">
                        <p class="truncate text-sm font-medium text-stone-800 dark:text-stone-100">
                            {{ auth()->user()->name }}
                        </p>
                        <p class="truncate text-xs text-stone-500 dark:text-stone-400">{{ auth()->user()->email }}</p>
                    </div>
                @endauth
            </aside>

            <main class="min-w-0 flex-1 px-4 py-8 sm:px-8 md:py-10">
                <div class="mx-auto max-w-2xl">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>
</body>

</html>