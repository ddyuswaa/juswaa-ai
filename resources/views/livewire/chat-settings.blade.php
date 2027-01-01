{{-- Renders the chat settings interface view. --}}
<section
    x-data="{
        snapshot: null,
        languageSearch: '',
        refreshSnapshot() {
            this.snapshot = {
                tone: this.$wire.tone,
                language: this.$wire.language,
                rules: this.$wire.rules,
                theme: this.$wire.theme,
            };
        },
        isDirty() {
            if (! this.snapshot) { return false; }

            return this.$wire.tone !== this.snapshot.tone
                || this.$wire.language !== this.snapshot.language
                || this.$wire.rules !== this.snapshot.rules
                || this.$wire.theme !== this.snapshot.theme;
        },
        async attemptClose() {
            if (this.isDirty() && ! window.confirm('You have unsaved changes. Close settings and discard them?')) {
                return;
            }

            await this.$wire.closeSettings();
            this.snapshot = null;
            this.languageSearch = '';
            this.$nextTick(() => document.querySelector('[data-settings-trigger]')?.focus());
        }
    }"
    x-on:chat-settings-opened.window="refreshSnapshot()"
    x-on:chat-settings-saved.window="refreshSnapshot()"
    x-on:instructions-saved.window="if ($event.detail?.theme) { window.applyTheme($event.detail.theme, true); }"
>
    <div x-cloak x-show="$wire.open" class="fixed inset-0 z-50 flex items-stretch justify-center sm:items-center sm:p-4"
        role="dialog" aria-modal="true" aria-labelledby="chat-settings-title"
        x-on:keydown.escape.window="if ($wire.open) attemptClose()"
        x-trap="$wire.open">
        <div class="absolute inset-0 bg-black/50" x-on:click="attemptClose()" aria-hidden="true"></div>

        <div class="relative flex h-full min-h-0 w-full flex-col overflow-hidden border border-stone-200 bg-white shadow-2xl sm:h-auto sm:max-h-[85vh] sm:max-w-2xl sm:rounded-2xl dark:border-stone-700 dark:bg-stone-950">
            <header class="flex shrink-0 items-center justify-between gap-3 border-b border-stone-200 px-5 py-4 dark:border-stone-800">
                <h2 id="chat-settings-title" class="text-base font-semibold text-stone-900 dark:text-stone-100">Settings</h2>
                <button type="button" x-on:click="attemptClose()" aria-label="Close settings"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-stone-500 transition hover:bg-stone-100 hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:text-stone-400 dark:hover:bg-stone-800 dark:hover:text-white">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" /></svg>
                </button>
            </header>

            @if ($isSignedIn)
                <div class="flex shrink-0 gap-1 overflow-x-auto border-b border-stone-200 px-4 py-2 dark:border-stone-800" role="tablist" aria-label="Settings sections">
                    @foreach (['ai' => 'AI replies', 'appearance' => 'Appearance', 'memory' => 'Memory'] as $key => $label)
                        <button type="button" role="tab" wire:key="tab-{{ $key }}"
                            :aria-selected="($wire.tab === '{{ $key }}').toString()" x-on:click="$wire.tab = '{{ $key }}'"
                            :class="$wire.tab === '{{ $key }}' ? 'bg-stone-200/80 text-stone-900 dark:bg-stone-800 dark:text-stone-100' : 'text-stone-600 hover:text-stone-900 dark:text-stone-400 dark:hover:text-stone-100'"
                            class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400">{{ $label }}</button>
                    @endforeach
                </div>
            @endif

            <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 py-5">
                @guest
                    <p class="rounded-xl bg-stone-100 px-4 py-3 text-sm leading-6 text-stone-700 dark:bg-stone-800 dark:text-stone-200">
                        Settings are saved to your account. Sign in to change them.
                    </p>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <a href="{{ route('login') }}" wire:navigate
                            class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:bg-stone-100 dark:text-stone-900 dark:hover:bg-white">Sign in</a>
                        <a href="{{ route('register') }}" wire:navigate
                            class="rounded-lg border border-stone-300 px-4 py-2 text-sm font-medium text-stone-700 transition hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:border-stone-700 dark:text-stone-200 dark:hover:bg-stone-800">Create an account</a>
                    </div>
                @endguest

                @auth
                    <div x-show="$wire.tab === 'ai'" class="space-y-5">
                        <div>
                            <label for="chat-settings-tone" class="block text-sm font-medium text-stone-800 dark:text-stone-200">Tone</label>
                            <select id="chat-settings-tone" wire:model="tone"
                                class="mt-1 block w-full rounded-lg border-stone-300 bg-white text-sm text-stone-900 shadow-sm focus:border-stone-500 focus:ring-stone-500 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100">
                                @foreach ($tones as $option)
                                    <option value="{{ $option }}">{{ ucfirst($option) }}</option>
                                @endforeach
                            </select>
                            @error('tone') <p role="alert" class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <span id="chat-settings-language-label" class="block text-sm font-medium text-stone-800 dark:text-stone-200">Reply language</span>
                            <input type="search" x-model="languageSearch" maxlength="50" autocomplete="off" placeholder="Search languages" aria-label="Search languages"
                                class="mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-900 shadow-sm placeholder:text-stone-400 focus:border-stone-500 focus:ring-stone-500 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100 dark:placeholder:text-stone-500">
                            <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-3" role="radiogroup" aria-labelledby="chat-settings-language-label">
                                @foreach ($languages as $option)
                                    <button type="button" role="radio"
                                        x-show="'{{ mb_strtolower($option) }}'.includes(languageSearch.trim().toLowerCase())"
                                        :aria-checked="($wire.language === '{{ $option }}').toString()"
                                        x-on:click="$wire.language = '{{ $option }}'"
                                        :class="$wire.language === '{{ $option }}'
                                            ? 'border-stone-900 bg-stone-100 ring-2 ring-stone-900/20 dark:border-stone-200 dark:bg-stone-800 dark:ring-stone-200/20'
                                            : 'border-stone-200 bg-white hover:border-stone-300 hover:bg-stone-50 dark:border-stone-700 dark:bg-stone-900 dark:hover:border-stone-600 dark:hover:bg-stone-800/70'"
                                        class="flex items-center justify-between gap-2 rounded-xl border px-3 py-2.5 text-left text-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400">
                                        <span class="font-medium text-stone-800 dark:text-stone-100">{{ $option }}</span>
                                        <svg x-show="$wire.language === '{{ $option }}'" class="h-4 w-4 shrink-0 text-stone-800 dark:text-stone-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" /></svg>
                                    </button>
                                @endforeach
                            </div>
                            @error('language') <p role="alert" class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="chat-settings-rules" class="block text-sm font-medium text-stone-800 dark:text-stone-200">Custom instructions</label>
                            <textarea id="chat-settings-rules" wire:model="rules" rows="5" maxlength="1000"
                                placeholder="Use plain language. Give examples when they help. Ask one question at a time."
                                class="mt-1 block w-full rounded-lg border-stone-300 bg-white text-sm text-stone-900 shadow-sm placeholder:text-stone-400 focus:border-stone-500 focus:ring-stone-500 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100 dark:placeholder:text-stone-500"></textarea>
                            <div class="mt-1 flex items-center justify-between gap-3 text-xs text-stone-500 dark:text-stone-400">
                                <span>Up to 1,000 characters.</span>
                                <span class="tabular-nums">{{ mb_strlen($rules) }}/1000</span>
                            </div>
                            @error('rules') <p role="alert" class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <button type="button" wire:click="saveAi" wire:loading.attr="disabled" wire:target="saveAi"
                                class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 disabled:opacity-50 dark:bg-stone-100 dark:text-stone-900 dark:hover:bg-white">Save AI replies</button>
                            @if ($savedMessage && $tab === 'ai')
                                <span role="status" class="text-xs text-stone-600 dark:text-stone-300">{{ $savedMessage }}</span>
                            @endif
                        </div>
                    </div>

                    <div x-show="$wire.tab === 'appearance'" class="space-y-5">
                        <div>
                            <span id="chat-settings-theme-label" class="block text-sm font-medium text-stone-800 dark:text-stone-200">Color theme</span>
                            <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-3" role="radiogroup" aria-labelledby="chat-settings-theme-label">
                                @foreach ($themes as $key => $meta)
                                    <button type="button" role="radio"
                                        :aria-checked="($wire.theme === '{{ $key }}').toString()"
                                        x-on:click="$wire.theme = '{{ $key }}'"
                                        :class="$wire.theme === '{{ $key }}'
                                            ? 'border-stone-900 bg-stone-100 ring-2 ring-stone-900/20 dark:border-stone-200 dark:bg-stone-800 dark:ring-stone-200/20'
                                            : 'border-stone-200 bg-white hover:border-stone-300 hover:bg-stone-50 dark:border-stone-700 dark:bg-stone-900 dark:hover:border-stone-600 dark:hover:bg-stone-800/70'"
                                        class="flex items-center justify-between gap-2 rounded-xl border px-3 py-2.5 text-left text-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400">
                                        <span class="flex items-center gap-2.5">
                                            <span class="h-4 w-4 shrink-0 rounded-full border border-stone-300 dark:border-stone-600" style="background-color: {{ $meta['swatch'] }};" aria-hidden="true"></span>
                                            <span class="font-medium text-stone-800 dark:text-stone-100">{{ $meta['label'] }}</span>
                                        </span>
                                        <svg x-show="$wire.theme === '{{ $key }}'" class="h-4 w-4 shrink-0 text-stone-800 dark:text-stone-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" /></svg>
                                    </button>
                                @endforeach
                            </div>
                            @error('theme') <p role="alert" class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                            <p class="mt-2 text-xs text-stone-500 dark:text-stone-400">Choose a color theme. Saved themes sync across your sessions.</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <button type="button" wire:click="saveAppearance" wire:loading.attr="disabled" wire:target="saveAppearance"
                                class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 disabled:opacity-50 dark:bg-stone-100 dark:text-stone-900 dark:hover:bg-white">Save theme</button>
                            @if ($savedMessage && $tab === 'appearance')
                                <span role="status" class="text-xs text-stone-600 dark:text-stone-300">{{ $savedMessage }}</span>
                            @endif
                        </div>
                    </div>

                    <div x-show="$wire.tab === 'memory'">
                        <livewire:settings.memories />
                    </div>
                @endauth
            </div>
        </div>
    </div>
</section>
