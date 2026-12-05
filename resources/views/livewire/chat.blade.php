<div class="grid grid-cols-1 md:grid-cols-4 gap-6">
    <aside class="md:col-span-1">
        <livewire:chat-sidebar />
    </aside>

    <section class="md:col-span-3 space-y-4">
    <style>
        .md>*+* {
            margin-top: .6rem;
        }

        .md h1,
        .md h2,
        .md h3 {
            font-weight: 600;
            margin-top: 1rem;
        }

        .md h1 {
            font-size: 1.25rem;
        }

        .md h2 {
            font-size: 1.15rem;
        }

        .md h3 {
            font-size: 1.05rem;
        }

        .md ul {
            list-style: disc;
            padding-left: 1.25rem;
        }

        .md ol {
            list-style: decimal;
            padding-left: 1.25rem;
        }

        .md code {
            background: rgba(0, 0, 0, .08);
            padding: .1rem .3rem;
            border-radius: .25rem;
            font-size: .9em;
        }

        .md pre {
            background: #1f2937;
            color: #f3f4f6;
            padding: .75rem;
            border-radius: .5rem;
            overflow-x: auto;
        }

        .md pre code {
            background: none;
            padding: 0;
        }

        .md a {
            text-decoration: underline;
        }

        .md hr {
            border-color: rgba(0, 0, 0, .15);
        }
    </style>

    <div class="space-y-3">
        @foreach ($messages as $m)
            <div wire:key="m-{{ $m->id }}" class="flex {{ $m->role === 'user' ? 'justify-end' : 'justify-start' }}">
                @if ($m->role === 'user')
                    <div class="max-w-[85%] rounded-lg px-3 py-2 bg-indigo-600 text-white whitespace-pre-wrap">{{ $m->content }}
                    </div>
                @else
                    <div class="md max-w-[85%] rounded-lg px-3 py-2 bg-gray-200 text-gray-900">
                        {!! str($m->content)->markdown(['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                    </div>
                @endif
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
    </section>
</div>
