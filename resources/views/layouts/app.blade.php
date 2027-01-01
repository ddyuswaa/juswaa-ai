{{-- Renders the app interface view. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title.' — ' : '' }}Ddyuswaa</title>

        <x-theme-script />

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>
            .chat-page-shell {
                height: 100vh;
                height: 100dvh;
                min-height: 0;
                overflow: hidden;
            }

            .chat-page-shell > main {
                height: 100%;
                min-height: 0;
                overflow: hidden;
            }
        </style>
    </head>
    <body class="font-sans antialiased text-stone-900 dark:bg-stone-950 dark:text-stone-100">
        <div @class(['min-h-screen bg-stone-50 dark:bg-stone-950', 'chat-page-shell' => request()->routeIs('chats.*')])>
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
            <main @class(['h-full min-h-0' => request()->routeIs('chats.*')])>
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
