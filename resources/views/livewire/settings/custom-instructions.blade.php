{{-- Renders the custom instructions interface view. --}}
<section
    x-data="{
        selectedTheme: @entangle('theme'),
        themes: @js(array_keys($themes)),
        init() {
            const activeTheme = window.getActiveTheme?.();
            if (activeTheme && this.themes.includes(activeTheme)) {
                this.selectedTheme = activeTheme;
            }
        },
        chooseTheme(key) {
            if (! this.themes.includes(key)) {
                return;
            }
            this.selectedTheme = key;
            if (window.applyTheme) {
                window.applyTheme(key, false);
            }
        },
        moveFocus(currentIndex, delta) {
            const buttons = this.$refs.themeGroup?.querySelectorAll('[role=radio]');
            if (! buttons || buttons.length === 0) {
                return;
            }
            const nextIndex = (currentIndex + delta + buttons.length) % buttons.length;
            const nextKey = this.themes[nextIndex];
            this.chooseTheme(nextKey);
            buttons[nextIndex].focus();
        }
    }"
    x-on:instructions-saved.window="if (window.applyTheme && $event.detail?.theme) { window.applyTheme($event.detail.theme, true); }"
    x-on:theme-changed.window="if ($event.detail?.theme && themes.includes($event.detail.theme)) { selectedTheme = $event.detail.theme; }"
>
    <form wire:submit="save" class="space-y-10">
        <section id="ai-replies" class="scroll-mt-8 space-y-6">
            <header>
                <h2 class="text-base font-semibold text-stone-900 dark:text-stone-100">AI replies</h2>
                <p class="mt-1 text-sm leading-6 text-stone-500 dark:text-stone-400">Choose how Ddyuswaa answers you. Changes apply to your next reply.</p>
            </header>

            <div>
                <x-input-label for="tone" value="Tone" />
                <select wire:model="tone" id="tone" class="mt-1 block w-full rounded-lg border-stone-300 bg-white text-sm text-stone-900 shadow-sm focus:border-stone-500 focus:ring-stone-500 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100">
                    @foreach ($tones as $option)
                        <option value="{{ $option }}">{{ ucfirst($option) }}</option>
                    @endforeach
                </select>
                <x-input-error class="mt-2" :messages="$errors->get('tone')" />
            </div>

            <div>
                <x-input-label for="language" value="Reply language" />
                <select wire:model="language" id="language" class="mt-1 block w-full rounded-lg border-stone-300 bg-white text-sm text-stone-900 shadow-sm focus:border-stone-500 focus:ring-stone-500 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100">
                    @foreach ($languages as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </select>
                <x-input-error class="mt-2" :messages="$errors->get('language')" />
            </div>

            <div>
                <x-input-label for="rules" value="Custom instructions" />
                <textarea wire:model="rules" id="rules" rows="5" maxlength="1000" placeholder="Use plain language. Give examples when they help. Ask one question at a time." class="mt-1 block w-full rounded-lg border-stone-300 bg-white text-sm text-stone-900 shadow-sm placeholder:text-stone-400 focus:border-stone-500 focus:ring-stone-500 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100 dark:placeholder:text-stone-500"></textarea>
                <p class="mt-1 text-sm text-stone-500 dark:text-stone-400">Add preferences that apply to your AI replies. Up to 1,000 characters.</p>
                <x-input-error class="mt-2" :messages="$errors->get('rules')" />
            </div>
        </section>

        <section id="appearance" class="scroll-mt-8 space-y-5 border-t border-stone-200 pt-8 dark:border-stone-800">
            <header>
                <h2 class="text-base font-semibold text-stone-900 dark:text-stone-100">Appearance</h2>
                <p class="mt-1 text-sm leading-6 text-stone-500 dark:text-stone-400">Choose a color theme. Saved themes sync across your sessions.</p>
            </header>

            <div
                x-ref="themeGroup"
                role="radiogroup"
                aria-label="Color theme"
                class="grid grid-cols-2 gap-3 sm:grid-cols-3"
            >
                @foreach ($themes as $key => $meta)
                    <button
                        type="button"
                        role="radio"
                        :aria-checked="(selectedTheme === '{{ $key }}').toString()"
                        @click="chooseTheme('{{ $key }}')"
                        @keydown.right.prevent="moveFocus({{ $loop->index }}, 1)"
                        @keydown.down.prevent="moveFocus({{ $loop->index }}, 1)"
                        @keydown.left.prevent="moveFocus({{ $loop->index }}, -1)"
                        @keydown.up.prevent="moveFocus({{ $loop->index }}, -1)"
                        :class="selectedTheme === '{{ $key }}'
                            ? 'border-stone-900 bg-stone-100 ring-2 ring-stone-900/20 dark:border-stone-200 dark:bg-stone-800 dark:ring-stone-200/20'
                            : 'border-stone-200 bg-white hover:border-stone-300 hover:bg-stone-50 dark:border-stone-700 dark:bg-stone-900 dark:hover:border-stone-600 dark:hover:bg-stone-800/70'"
                        class="flex items-center justify-between gap-2 rounded-xl border px-3 py-2.5 text-left text-sm transition focus:outline-none focus:ring-2 focus:ring-stone-500"
                    >
                        <span class="flex items-center gap-2.5">
                            <span
                                class="h-4 w-4 shrink-0 rounded-full border border-stone-300 dark:border-stone-600"
                                style="background-color: {{ $meta['swatch'] }};"
                                aria-hidden="true"
                            ></span>
                            <span class="font-medium text-stone-800 dark:text-stone-100">{{ $meta['label'] }}</span>
                        </span>
                        <svg
                            x-show="selectedTheme === '{{ $key }}'"
                            x-cloak
                            class="h-4 w-4 shrink-0 text-stone-800 dark:text-stone-100"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            aria-hidden="true"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </button>
                @endforeach
            </div>
            <x-input-error class="mt-2" :messages="$errors->get('theme')" />
        </section>

        <div class="flex flex-wrap items-center gap-4 border-t border-stone-200 pt-8 dark:border-stone-800">
            <x-primary-button>{{ __('Save settings') }}</x-primary-button>
            <button type="button" wire:click="resetToDefault"
                class="rounded-lg border border-stone-300 px-4 py-2 text-sm font-medium text-stone-700 transition hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:border-stone-700 dark:text-stone-200 dark:hover:bg-stone-800">
                {{ __('Reset to default') }}
            </button>
            <x-action-message on="instructions-saved">{{ __('Settings saved.') }}</x-action-message>
        </div>
    </form>
</section>
