{{-- Renders the projects interface view. --}}
<section class="space-y-8">
    @if ($message)
        <p role="status" class="rounded-xl bg-emerald-50 px-4 py-2.5 text-sm text-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-100">{{ $message }}</p>
    @endif

    @if ($selected === null)
        @unless ($embedded)
            <header>
                <h2 class="text-base font-semibold text-stone-900 dark:text-stone-100">Projects</h2>
                <p class="mt-1 text-sm leading-6 text-stone-500 dark:text-stone-400">Group chats into a project. Each chat in a project uses the project's instructions and reference files.</p>
            </header>
        @endunless

        <form wire:submit="create" class="space-y-2">
            <label for="project-name" class="block text-sm font-medium text-stone-800 dark:text-stone-200">New project name</label>
            <div class="flex flex-wrap gap-2">
                <input id="project-name" type="text" wire:model="createName" maxlength="{{ \App\Livewire\Projects::MAX_NAME }}" x-on:input="$dispatch('projects-dirty')"
                    placeholder="For example: Thesis"
                    class="min-w-0 flex-1 rounded-lg border-stone-300 bg-white text-sm text-stone-900 shadow-sm placeholder:text-stone-400 focus:border-stone-500 focus:ring-stone-500 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100 dark:placeholder:text-stone-500">
                <button type="submit" wire:loading.attr="disabled" wire:target="create"
                    class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 disabled:opacity-50 dark:bg-stone-100 dark:text-stone-900 dark:hover:bg-white">Create project</button>
            </div>
            @error('createName') <p role="alert" class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
        </form>

        @if ($projects->isEmpty())
            <p class="rounded-xl bg-stone-100 px-4 py-3 text-sm text-stone-600 dark:bg-stone-800/60 dark:text-stone-300">No projects yet. Create one above.</p>
        @else
            <ul class="space-y-2">
                @foreach ($projects as $project)
                    <li wire:key="project-{{ $project->id }}">
                        <button type="button" wire:click="select({{ $project->id }})"
                            class="flex w-full items-center justify-between gap-3 rounded-xl border border-stone-200 bg-white px-4 py-3 text-left transition hover:bg-stone-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:border-stone-700 dark:bg-stone-900 dark:hover:bg-stone-800">
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-medium text-stone-900 dark:text-stone-100">{{ $project->name }}</span>
                                <span class="mt-0.5 block text-xs text-stone-500 dark:text-stone-400">{{ $project->conversations_count }} {{ $project->conversations_count === 1 ? 'chat' : 'chats' }} · {{ $project->files_count }} {{ $project->files_count === 1 ? 'file' : 'files' }}</span>
                            </span>
                            <svg class="h-4 w-4 shrink-0 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" /></svg>
                        </button>
                    </li>
                @endforeach
            </ul>
        @endif
    @else
        <div>
            <button type="button" wire:click="back"
                class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-sm text-stone-600 transition hover:bg-stone-100 hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:text-stone-300 dark:hover:bg-stone-800 dark:hover:text-white">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                All projects
            </button>
        </div>

        <form wire:submit="save({{ $selected->id }})" class="space-y-5">
            <div>
                <label for="editing-name" class="block text-sm font-medium text-stone-800 dark:text-stone-200">Project name</label>
                <input id="editing-name" type="text" wire:model="editingName" maxlength="{{ \App\Livewire\Projects::MAX_NAME }}" x-on:input="$dispatch('projects-dirty')"
                    class="mt-1 block w-full rounded-lg border-stone-300 bg-white text-sm text-stone-900 shadow-sm focus:border-stone-500 focus:ring-stone-500 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100">
                @error('editingName') <p role="alert" class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="editing-instructions" class="block text-sm font-medium text-stone-800 dark:text-stone-200">Project instructions</label>
                <textarea id="editing-instructions" wire:model="editingInstructions" rows="5" maxlength="{{ $maxInstructions }}" x-on:input="$dispatch('projects-dirty')"
                    placeholder="For example: Answer in simple English. Use the reference files for facts about my thesis."
                    class="mt-1 block w-full rounded-lg border-stone-300 bg-white text-sm text-stone-900 shadow-sm placeholder:text-stone-400 focus:border-stone-500 focus:ring-stone-500 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100 dark:placeholder:text-stone-500"></textarea>
                <div class="mt-1 flex items-center justify-between gap-3 text-xs text-stone-500 dark:text-stone-400">
                    <span>Used only in this project's chats. Up to {{ number_format($maxInstructions) }} characters.</span>
                    <span class="tabular-nums">{{ mb_strlen($editingInstructions) }}/{{ $maxInstructions }}</span>
                </div>
                @error('editingInstructions') <p role="alert" class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <button type="submit" wire:loading.attr="disabled" wire:target="save"
                class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 disabled:opacity-50 dark:bg-stone-100 dark:text-stone-900 dark:hover:bg-white">Save project</button>
        </form>

        <section class="space-y-3 border-t border-stone-200 pt-6 dark:border-stone-800">
            <header>
                <h3 class="text-sm font-semibold text-stone-900 dark:text-stone-100">Reference files</h3>
                <p class="mt-1 text-sm leading-6 text-stone-500 dark:text-stone-400">Text from these files is sent with replies in this project's chats. Up to {{ $maxFiles }} files, 5 MB each. PDF, TXT, MD, CSV, or JSON.</p>
            </header>

            @if ($selected->files->isEmpty())
                <p class="text-sm text-stone-500 dark:text-stone-400">No reference files yet.</p>
            @else
                <ul class="space-y-2">
                    @foreach ($selected->files as $file)
                        <li wire:key="project-file-{{ $file->id }}" class="flex items-center gap-3 rounded-xl border border-stone-200 p-2 dark:border-stone-700">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-stone-100 text-[10px] font-semibold tracking-wide text-stone-600 dark:bg-stone-800 dark:text-stone-300">{{ strtoupper(pathinfo($file->name, PATHINFO_EXTENSION) ?: 'FILE') }}</span>
                            <span class="min-w-0 flex-1 truncate text-sm text-stone-800 dark:text-stone-100">{{ $file->name }}</span>
                            <button type="button" wire:click="removeFile({{ $selected->id }}, {{ $file->id }})" wire:confirm="Remove this reference file from the project?"
                                class="rounded-lg px-2 py-1 text-xs text-stone-500 hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:hover:bg-stone-800">Remove</button>
                        </li>
                    @endforeach
                </ul>
            @endif

            <form wire:submit="uploadFiles({{ $selected->id }})" class="space-y-2">
                <label for="project-files" class="block text-sm font-medium text-stone-800 dark:text-stone-200">Add reference files</label>
                <input id="project-files" type="file" wire:model="files" multiple accept="application/pdf,.txt,.md,.csv,.json" x-on:change="$dispatch('projects-dirty')"
                    class="block w-full text-sm text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-stone-900 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-white hover:file:bg-stone-700 dark:text-stone-300 dark:file:bg-stone-100 dark:file:text-stone-900">
                @error('files') <p role="alert" class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                @error('files.*') <p role="alert" class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                <button type="submit" wire:loading.attr="disabled" wire:target="files,uploadFiles"
                    class="rounded-lg border border-stone-300 px-4 py-2 text-sm font-medium text-stone-700 transition hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 disabled:opacity-50 dark:border-stone-700 dark:text-stone-200 dark:hover:bg-stone-800">Upload files</button>
            </form>
        </section>

        <section class="space-y-3 border-t border-stone-200 pt-6 dark:border-stone-800">
            <header>
                <h3 class="text-sm font-semibold text-stone-900 dark:text-stone-100">Chats in this project</h3>
                <p class="mt-1 text-sm leading-6 text-stone-500 dark:text-stone-400">Only these chats use the project instructions and reference files.</p>
            </header>

            @if ($selected->conversations->isEmpty())
                <p class="text-sm text-stone-500 dark:text-stone-400">No chats in this project yet.</p>
            @else
                <ul class="space-y-2">
                    @foreach ($selected->conversations as $conversation)
                        <li wire:key="project-chat-{{ $conversation->id }}" class="flex items-center gap-3 rounded-xl border border-stone-200 p-2 dark:border-stone-700">
                            <a href="{{ route('chats.show', $conversation) }}" wire:navigate
                                class="min-w-0 flex-1 truncate px-1 text-sm text-stone-800 hover:underline dark:text-stone-100">{{ $conversation->title }}</a>
                            <button type="button" wire:click="removeChat({{ $selected->id }}, {{ $conversation->id }})"
                                class="rounded-lg px-2 py-1 text-xs text-stone-500 hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:hover:bg-stone-800">Remove</button>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($availableChats->isNotEmpty())
                <form wire:submit="addChat({{ $selected->id }})" class="flex flex-wrap items-end gap-2">
                    <div class="min-w-0 flex-1">
                        <label for="add-chat" class="block text-sm font-medium text-stone-800 dark:text-stone-200">Add an existing chat</label>
                        <select id="add-chat" wire:model="addChatId" x-on:change="$dispatch('projects-dirty')"
                            class="mt-1 block w-full rounded-lg border-stone-300 bg-white text-sm text-stone-900 shadow-sm focus:border-stone-500 focus:ring-stone-500 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100">
                            <option value="">Choose a chat</option>
                            @foreach ($availableChats as $chat)
                                <option value="{{ $chat->id }}">{{ $chat->title }}</option>
                            @endforeach
                        </select>
                        @error('addChatId') <p role="alert" class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" wire:loading.attr="disabled" wire:target="addChat"
                        class="rounded-lg border border-stone-300 px-4 py-2 text-sm font-medium text-stone-700 transition hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 disabled:opacity-50 dark:border-stone-700 dark:text-stone-200 dark:hover:bg-stone-800">Add chat</button>
                </form>
            @endif

            <form method="POST" action="{{ route('projects.chats.store', $selected) }}">
                @csrf
                <button class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:bg-stone-100 dark:text-stone-900 dark:hover:bg-white">
                    New chat in this project
                </button>
            </form>
        </section>

        <section class="border-t border-stone-200 pt-6 dark:border-stone-800">
            <button type="button" wire:click="delete({{ $selected->id }})" wire:confirm="Delete this project? Its chats are kept, but the project instructions and reference files are removed."
                class="rounded-lg border border-red-300 px-4 py-2 text-sm font-medium text-red-700 transition hover:bg-red-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400 dark:border-red-800 dark:text-red-300 dark:hover:bg-red-950">Delete project</button>
        </section>
    @endif
</section>
