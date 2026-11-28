<div class="space-y-4">
    <div class="space-y-3">
        @foreach ($messages as $m)
            <div class="{{ $m->role === 'user' ? 'text-right' : 'text-left' }}">
                <span
                    class="inline-block max-w-[85%] rounded-lg px-3 py-2 whitespace-pre-wrap
                                {{ $m->role === 'user' ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-900' }}">{{ $m->content }}</span>
            </div>
        @endforeach
    </div>

    @if ($error)
        <p class="text-red-600 text-sm">{{ $error }}</p>
    @endif

    <form wire:submit="send" class="flex gap-2">
        <input wire:model="input" type="text" placeholder="Ask anything..." class="flex-1 rounded border-gray-300">
        <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded">Send</button>
    </form>
    <div wire:loading wire:target="send" class="text-sm text-gray-500">Thinking...</div>
</div>