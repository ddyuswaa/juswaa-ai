<x-app-layout>
    <div class="flex h-full min-h-0 bg-white text-stone-900 dark:bg-stone-950 dark:text-stone-100">
        <livewire:chat-sidebar :current="$conversation->id" />
        <div class="min-w-0 flex-1">
            <livewire:chat :conversation="$conversation" />
        </div>
    </div>
</x-app-layout>
