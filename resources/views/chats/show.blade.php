<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl">{{ $conversation->title }}</h2>
    </x-slot>

    <div class="py-6 max-w-6xl mx-auto sm:px-6 lg:px-8">
        <livewire:chat :conversation="$conversation" />
    </div>
</x-app-layout>
