{{-- Renders the show interface view. --}}
<x-app-layout>
    <div class="flex h-full min-h-0 bg-white text-stone-900 dark:bg-stone-950 dark:text-stone-100">
        <livewire:chat-sidebar :current="$conversation->id" />
        <div class="flex min-h-0 min-w-0 flex-1 flex-col">
            <livewire:chat :conversation="$conversation" />
        </div>
    </div>
    <livewire:chat-settings />
    <livewire:projects-modal />
</x-app-layout>
