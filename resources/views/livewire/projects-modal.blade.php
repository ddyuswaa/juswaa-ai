{{-- Renders the projects modal interface view. --}}
<section
    x-data="{
        dirty: false,
        async attemptClose() {
            if (this.dirty && ! window.confirm('You have unsaved changes. Close projects and discard them?')) {
                return;
            }

            await this.$wire.closeModal();
            this.dirty = false;
            this.$nextTick(() => document.querySelector('[data-projects-trigger]')?.focus());
        }
    }"
    x-on:projects-dirty.window="dirty = true"
    x-on:projects-saved.window="dirty = false"
>
    <div x-cloak x-show="$wire.open" class="fixed inset-0 z-50 flex items-stretch justify-center sm:items-center sm:p-4"
        role="dialog" aria-modal="true" aria-labelledby="projects-modal-title"
        x-on:keydown.escape.window="if ($wire.open) attemptClose()"
        x-trap="$wire.open">
        <div class="absolute inset-0 bg-black/50" x-on:click="attemptClose()" aria-hidden="true"></div>

        <div class="relative flex h-full min-h-0 w-full flex-col overflow-hidden border border-stone-200 bg-white shadow-2xl sm:h-auto sm:max-h-[85vh] sm:max-w-2xl sm:rounded-2xl dark:border-stone-700 dark:bg-stone-950">
            <header class="flex shrink-0 items-center justify-between gap-3 border-b border-stone-200 px-5 py-4 dark:border-stone-800">
                <h2 id="projects-modal-title" class="text-base font-semibold text-stone-900 dark:text-stone-100">Projects</h2>
                <button type="button" x-on:click="attemptClose()" aria-label="Close projects"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-stone-500 transition hover:bg-stone-100 hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:text-stone-400 dark:hover:bg-stone-800 dark:hover:text-white">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" /></svg>
                </button>
            </header>

            <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 py-5">
                @auth
                    <livewire:projects :embedded="true" />
                @else
                    <p class="rounded-xl bg-stone-100 px-4 py-3 text-sm leading-6 text-stone-700 dark:bg-stone-800 dark:text-stone-200">
                        Projects are saved to your account. Sign in to use them.
                    </p>
                @endauth
            </div>
        </div>
    </div>
</section>
