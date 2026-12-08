<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <script>
            try {
                const savedTheme = localStorage.getItem('theme');
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                if (savedTheme === 'dark' || (savedTheme === null && prefersDark)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (error) {
                // Theme storage may be unavailable in restricted browser contexts.
            }
        </script>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-stone-900 dark:bg-stone-950 dark:text-stone-100">
        <div class="min-h-screen bg-stone-50 dark:bg-stone-950">
            @auth
                @unless (request()->routeIs('chats.*'))
                    <livewire:layout.navigation />
                @endunless
            @endauth

            <!-- Page Heading -->
            @if (isset($header))
                <header class="bg-white shadow dark:bg-stone-900">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        <div class="text-stone-800 dark:text-stone-100">{{ $header }}</div>
                    </div>
                </header>
            @endif

            <!-- Page Content -->
            <main @class(['min-h-screen' => request()->routeIs('chats.*')])>
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
