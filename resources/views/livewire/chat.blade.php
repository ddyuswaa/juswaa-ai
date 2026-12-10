<section class="flex min-h-screen flex-col">
    <header
        class="sticky top-0 z-10 flex h-16 shrink-0 items-center justify-center border-b border-stone-100 bg-white/90 px-16 backdrop-blur md:px-8 dark:border-stone-800 dark:bg-stone-950/90">
        <h1 class="max-w-xl truncate text-sm font-medium text-stone-700 dark:text-stone-200">{{ $conversation->title }}
        </h1>
    </header>

    <style>
        .md>*+* {
            margin-top: .75rem;
        }

        .md h1,
        .md h2,
        .md h3 {
            font-weight: 600;
            margin-top: 1.25rem;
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
            background: #f5f5f4;
            padding: .1rem .3rem;
            border-radius: .25rem;
            font-size: .9em;
        }

        .dark .md code {
            background: #292524;
        }

        .md pre {
            background: #292524;
            color: #fafaf9;
            padding: 1rem;
            border-radius: .75rem;
            overflow-x: auto;
        }

        .md pre code {
            background: none;
            padding: 0;
        }

        .md a {
            text-decoration: underline;
            text-underline-offset: 2px;
        }

        .md hr {
            border-color: #e7e5e4;
        }

        .dark .md hr {
            border-color: #292524;
        }
    </style>

    <div class="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-6 px-5 pb-8 pt-8 sm:px-8">
        @if ($messages->isEmpty())
            <div class="flex flex-1 flex-col items-center justify-center pb-16 text-center">
                <div
                    class="mb-5 flex h-12 w-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-700 dark:bg-stone-800 dark:text-stone-200">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 3v2m0 14v2M3 12h2m14 0h2M5.64 5.64l1.42 1.42m9.88 9.88 1.42 1.42m0-12.72-1.42 1.42m-9.88 9.88-1.42 1.42M8 15.5c.7.9 2.05 1.5 4 1.5s3.3-.6 4-1.5M9 9h.01M15 9h.01" />
                    </svg>
                </div>
                <h2 class="text-xl font-semibold tracking-tight text-stone-800 dark:text-stone-100">Where should we start?
                </h2>
                <p class="mt-2 text-sm text-stone-500 dark:text-stone-400">Ask a question or tell me what you’re working on.
                </p>
            </div>
        @endif

        @foreach ($messages as $message)
            <div wire:key="m-{{ $message->id }}"
                class="flex {{ $message->role === 'user' ? 'justify-end' : 'justify-start' }}">
                @if ($message->role === 'user')
                    <div
                        class="max-w-[85%] whitespace-pre-wrap rounded-3xl bg-stone-100 px-5 py-3.5 text-[15px] leading-7 text-stone-800 dark:bg-stone-800 dark:text-stone-100">
                        {{ $message->content }}</div>
                @else
                    <div class="md max-w-full text-[15px] leading-7 text-stone-800 dark:text-stone-200">
                        {!! str($message->content)->markdown(['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    <div
        class="sticky bottom-0 bg-gradient-to-t from-white via-white to-white/0 px-4 pb-5 pt-3 sm:px-8 dark:from-stone-950 dark:via-stone-950 dark:to-stone-950/0">
        <div class="mx-auto max-w-3xl">
            @if ($error)
                <p class="mb-3 rounded-xl bg-red-50 px-4 py-2.5 text-sm text-red-700 dark:bg-red-950 dark:text-red-200">
                    {{ $error }}</p>
            @endif
            @error('input')
                <p
                    class="mb-3 rounded-xl bg-amber-50 px-4 py-2.5 text-sm text-amber-800 dark:bg-amber-950 dark:text-amber-200">
                    {{ $message }}</p>
            @enderror
            <form wire:submit="send"
                class="flex items-end gap-3 rounded-3xl border border-stone-200 bg-white p-3 shadow-[0_8px_30px_rgba(0,0,0,0.07)] transition focus-within:border-stone-300 dark:border-stone-700 dark:bg-stone-900 dark:focus-within:border-stone-600">
                <textarea wire:model="input" rows="1" placeholder="Message Ddyuswaa..."
                    class="max-h-40 min-h-11 flex-1 resize-y border-0 bg-transparent px-2 py-2.5 text-sm leading-6 text-stone-900 placeholder:text-stone-400 focus:ring-0 dark:text-stone-100 dark:placeholder:text-stone-500"></textarea>
                <button type="submit" wire:loading.attr="disabled" wire:target="send"
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-stone-900 text-white transition hover:bg-stone-700 disabled:cursor-wait disabled:opacity-50 dark:bg-stone-100 dark:text-stone-900 dark:hover:bg-white"
                    aria-label="Send message">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m-7 7 7-7 7 7" />
                    </svg>
                </button>
            </form>
            <p class="mt-2 text-center text-[11px] text-stone-400 dark:text-stone-500">AI can make mistakes. Check
                important information.</p>
            <div wire:loading wire:target="send" class="mt-2 text-center text-xs text-stone-500 dark:text-stone-400">
                Thinking…</div>
        </div>
    </div>
</section>