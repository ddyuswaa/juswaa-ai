<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl">My chats</h2>
    </x-slot>

    <div class="py-6 max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <form method="POST" action="{{ route('chats.store') }}">
            @csrf
            <button class="px-4 py-2 bg-indigo-600 text-white rounded">New chat</button>
        </form>

        @foreach ($conversations as $c)
            <a href="{{ route('chats.show', $c) }}" class="block p-3 bg-white rounded shadow">
                {{ $c->title }}
            </a>
        @endforeach
    </div>
</x-app-layout>